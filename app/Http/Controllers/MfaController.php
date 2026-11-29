<?php

namespace App\Http\Controllers;

use App\Mail\MfaOtpMail;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Services\OtpService;
use App\Services\QrCode;
use App\Services\SmsService;
use App\Services\TotpService;
use App\Services\WebAuthnService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\View\View;
use App\Support\RequestText;
use App\Support\CurrentPassword;

class MfaController extends Controller
{
    private const MFA_MAX_ATTEMPTS = 5;
    private const MFA_DECAY_SECONDS = 300;

    /** Nom de chaque methode dans le journal d'activite. */
    private const METHOD_LABELS = ['totp' => "application d'authentification", 'email' => 'e-mail', 'sms' => 'SMS', 'webauthn' => 'clé physique'];

    public function __construct(
        private TotpService   $totp,
        private OtpService    $otp,
        private SmsService    $sms,
        private WebAuthnService $webAuthn,
        private QrCode        $qrCode,
    ) {}

    // ══════════════════════════════════════════════════════════════════
    // PROFILE - TOTP
    // ══════════════════════════════════════════════════════════════════

    public function totpEnableForm(Request $request): View|RedirectResponse
    {
        $user   = $request->user();
        if ($user->hasTotp()) {
            return $this->totpAlreadyActive();
        }
        $secret = $request->session()->get('mfa_totp_setup_secret')
            ?? $this->totp->generateSecret();
        $request->session()->put('mfa_totp_setup_secret', $secret);

        // Nom affiche dans l'application d'authentification : celui de Parametres > General
        $otpauthUrl = $this->totp->getOtpauthUrl($user->email, $secret, setting('app_name', '') ?: config('app.name'));

        // QR code dessine sur le serveur : la cle secrete ne doit jamais etre envoyee a un service externe
        $qrSvg = $this->qrCode->svg($otpauthUrl);

        return view('profile.mfa-enable', compact('secret', 'qrSvg'));
    }

    public function totpEnable(Request $request): RedirectResponse
    {
        if ($request->user()->hasTotp()) {
            return $this->totpAlreadyActive();
        }
        $request->validate(['code' => 'required|string']);

        $secret = $request->session()->get('mfa_totp_setup_secret');
        if (!$secret) {
            return redirect()->route('mfa.totp.enable.form')
                ->withErrors(['code' => 'Session expirée, recommencez.']);
        }

        if (!$this->totp->verify($secret, $request->input('code'))) {
            return back()->withErrors(['code' => 'Code invalide. Vérifiez l\'heure de votre appareil.']);
        }

        // Generate recovery codes
        $plainCodes  = $this->generateRecoveryCodes();
        $hashedCodes = array_map(fn($c) => hash('sha256', $c), $plainCodes);

        $request->user()->update([
            'two_factor_secret'          => $secret,
            'two_factor_last_step'       => null,
            'two_factor_confirmed_at'    => now(),
            'two_factor_recovery_codes'  => json_encode($hashedCodes),
        ]);
        $request->session()->forget('mfa_totp_setup_secret');
        $request->session()->put('mfa_recovery_codes', $plainCodes);
        $this->logMethod(true, 'totp');

        return redirect()->route('mfa.recovery-codes');
    }

    /**
     * Une seule application a la fois : la remplacer sans rien demander invalidait les codes de secours et laissait
     * une session ouverte installer sa propre cle. Il faut la desactiver d'abord (mot de passe demande).
     */
    private function totpAlreadyActive(): RedirectResponse
    {
        return redirect()->route('profile.edit')
            ->with('error', "Une application d'authentification est déjà active : désactivez-la d'abord pour en associer une autre.");
    }

    public function totpDisable(Request $request): RedirectResponse
    {
        $request->validate(['password' => CurrentPassword::rules()]);

        $request->user()->update([
            'two_factor_secret'          => null,
            'two_factor_last_step'       => null,
            'two_factor_confirmed_at'    => null,
            'two_factor_recovery_codes'  => null,
        ]);
        $this->logMethod(false, 'totp');

        return redirect()->route('profile.edit')->with('status', 'mfa-totp-disabled');
    }

    public function recoveryCodesShow(Request $request): View|RedirectResponse
    {
        $codes = $request->session()->get('mfa_recovery_codes');
        if (!$codes) {
            return redirect()->route('profile.edit');
        }
        return view('profile.mfa-recovery-codes', compact('codes'));
    }

    public function recoveryCodesConfirm(Request $request): RedirectResponse
    {
        $request->session()->forget('mfa_recovery_codes');
        return redirect()->route('profile.edit')->with('status', 'mfa-totp-enabled');
    }

    public function recoveryCodesRegenerate(Request $request): RedirectResponse
    {
        $request->validate(['password' => CurrentPassword::rules()]);

        $plainCodes  = $this->generateRecoveryCodes();
        $hashedCodes = array_map(fn($c) => hash('sha256', $c), $plainCodes);

        $request->user()->update(['two_factor_recovery_codes' => json_encode($hashedCodes)]);
        $request->session()->put('mfa_recovery_codes', $plainCodes);
        ActivityLogger::log('Codes de secours régénérés');

        return redirect()->route('mfa.recovery-codes');
    }

    private function generateRecoveryCodes(int $count = 10): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $codes[] = strtolower(Str::random(5) . '-' . Str::random(5));
        }
        return $codes;
    }

    // ══════════════════════════════════════════════════════════════════
    // PROFILE - EMAIL OTP
    // ══════════════════════════════════════════════════════════════════

    public function emailEnable(Request $request): RedirectResponse
    {
        $user = $request->user();
        $code = $this->otp->generate($user, 'email');

        try {
            Mail::to($user->email)->send(new MfaOtpMail($code, 'email'));
        } catch (\Throwable $e) {
            return redirect()->route('profile.edit')
                ->withErrors(['mfa_email' => 'Impossible d\'envoyer l\'email. Vérifiez la configuration mail du site.']);
        }

        return redirect()->route('mfa.email.confirm')->with('status', 'code-sent');
    }

    public function emailConfirmForm(Request $request): View
    {
        return view('profile.mfa-confirm-email');
    }

    public function emailConfirm(Request $request): RedirectResponse
    {
        $request->validate(['code' => 'required|string']);

        if (!$this->otp->verify($request->user(), 'email', $request->input('code'))) {
            return back()->withErrors(['code' => 'Code invalide ou expiré.']);
        }

        $request->user()->update(['mfa_email_enabled' => true]);
        $this->logMethod(true, 'email');

        return redirect()->route('profile.edit')->with('status', 'mfa-email-enabled');
    }

    public function emailDisable(Request $request): RedirectResponse
    {
        $request->validate(['password' => CurrentPassword::rules()]);
        $request->user()->update(['mfa_email_enabled' => false]);
        $this->logMethod(false, 'email');

        return redirect()->route('profile.edit')->with('status', 'mfa-email-disabled');
    }

    // ══════════════════════════════════════════════════════════════════
    // PROFILE - SMS OTP
    // ══════════════════════════════════════════════════════════════════

    public function smsSetupForm(Request $request): View
    {
        $driver = $this->sms->driver();
        return view('profile.mfa-sms-setup', compact('driver'));
    }

    public function smsSetup(Request $request): RedirectResponse
    {
        $driver   = $this->sms->driver();
        $isNtfy   = $driver === 'ntfy';

        // Validation adaptée : ntfy = topic alphanumérique, autres = numéro de téléphone
        $request->validate(['contact' => $isNtfy
            ? 'required|string|max:100|regex:/^[a-zA-Z0-9_\-]+$/'
            : 'required|string|max:20|regex:/^\+?[0-9\s\-]{7,20}$/']);

        $contact = $isNtfy
            ? $request->input('contact')
            : preg_replace('/[\s\-]/', '', $request->input('contact'));

        $user = $request->user();
        // Un SMS par minute et par compte : sans cela, n'importe quel compte pourrait faire envoyer des SMS en boucle a un numero quelconque
        if (!$this->otp->canResend($user, 'sms')) {
            return back()->withErrors(['contact' => 'Attendez 60 secondes avant de demander un nouveau code.']);
        }
        $code = $this->otp->generate($user, 'sms');

        $sent = $this->sms->send($contact, 'Votre code ' . config('app.name') . ' : ' . $code);
        if (!$sent) {
            return back()->withErrors(['contact' => $isNtfy
                ? 'Impossible d\'envoyer la notification ntfy. Vérifiez le topic et la configuration.'
                : 'Impossible d\'envoyer le message. Vérifiez la configuration SMS.']);
        }

        $request->session()->put('mfa_sms_setup_phone', $contact);

        return redirect()->route('mfa.sms.confirm')->with('status', 'sms-sent');
    }

    public function smsConfirmForm(Request $request): View|RedirectResponse
    {
        if (!$request->session()->has('mfa_sms_setup_phone')) {
            return redirect()->route('mfa.sms.setup');
        }
        return view('profile.mfa-confirm-sms');
    }

    public function smsConfirm(Request $request): RedirectResponse
    {
        $request->validate(['code' => 'required|string']);

        $phone = $request->session()->get('mfa_sms_setup_phone');
        if (!$phone) return redirect()->route('mfa.sms.setup');

        if (!$this->otp->verify($request->user(), 'sms', $request->input('code'))) {
            return back()->withErrors(['code' => 'Code invalide ou expiré.']);
        }

        $request->user()->update(['mfa_sms_enabled' => true, 'mfa_phone' => $phone]);
        $request->session()->forget('mfa_sms_setup_phone');
        $this->logMethod(true, 'sms');

        return redirect()->route('profile.edit')->with('status', 'mfa-sms-enabled');
    }

    public function smsDisable(Request $request): RedirectResponse
    {
        $request->validate(['password' => CurrentPassword::rules()]);
        $request->user()->update(['mfa_sms_enabled' => false, 'mfa_phone' => null]);
        $this->logMethod(false, 'sms');

        return redirect()->route('profile.edit')->with('status', 'mfa-sms-disabled');
    }

    // ══════════════════════════════════════════════════════════════════
    // PROFILE - WebAuthn
    // ══════════════════════════════════════════════════════════════════

    public function webAuthnRegisterOptions(Request $request): JsonResponse
    {
        $options = $this->webAuthn->generateRegistrationOptions($request->user());
        $request->session()->put('webauthn_reg_challenge', $options['_challenge']);
        unset($options['_challenge']);

        return response()->json($options);
    }

    public function webAuthnRegister(Request $request): RedirectResponse
    {
        $request->validate([
            'attestation' => 'required|string',
            'key_name'    => 'nullable|string|max:50',
        ]);

        $challenge = $request->session()->get('webauthn_reg_challenge');
        if (!$challenge) {
            return back()->withErrors(['key' => 'Session expirée, recommencez.']);
        }

        $attestation = json_decode($request->input('attestation'), true);
        $credential  = $this->webAuthn->verifyRegistration(
            $attestation,
            $challenge,
            $request->input('key_name'),
        );

        if (!$credential) {
            return back()->withErrors(['key' => 'Enregistrement de la clé échoué.']);
        }

        $user        = $request->user();
        $credentials = $user->webAuthnCredentials();
        $credentials[] = $credential;
        $user->update(['mfa_webauthn_credentials' => json_encode($credentials)]);
        $request->session()->forget('webauthn_reg_challenge');
        $this->logMethod(true, 'webauthn');

        return redirect()->route('profile.edit')->with('status', 'mfa-webauthn-added');
    }

    public function webAuthnRemove(Request $request, string $credentialId): RedirectResponse
    {
        $request->validate(['password' => CurrentPassword::rules()]);

        $user        = $request->user();
        $credentials = array_filter(
            $user->webAuthnCredentials(),
            fn($c) => $c['id'] !== $credentialId
        );
        $user->update(['mfa_webauthn_credentials' => json_encode(array_values($credentials))]);
        $this->logMethod(false, 'webauthn');

        return redirect()->route('profile.edit')->with('status', 'mfa-webauthn-removed');
    }

    // ══════════════════════════════════════════════════════════════════
    // LOGIN CHALLENGE
    // ══════════════════════════════════════════════════════════════════

    public function challengeForm(Request $request): View|RedirectResponse
    {
        if (!$request->session()->has('mfa_user_id')) {
            return redirect()->route('login');
        }
        $user = User::find($request->session()->get('mfa_user_id'));
        if (!$user) return redirect()->route('login');

        $methods = $user->enabledMfaMethods();

        // Pre-generate WebAuthn assertion options if webauthn is enabled
        $webAuthnOptions = null;
        if (in_array('webauthn', $methods)) {
            $opts = $this->webAuthn->generateAssertionOptions($user);
            $request->session()->put('webauthn_assert_challenge', $opts['_challenge']);
            unset($opts['_challenge']);
            $webAuthnOptions = $opts;
        }

        return view('auth.mfa-challenge', compact('methods', 'webAuthnOptions'));
    }

    public function challengeSend(Request $request): RedirectResponse
    {
        $userId = $request->session()->get('mfa_user_id');
        if (!$userId) return redirect()->route('login');

        $user   = User::findOrFail($userId);
        $method = RequestText::get($request, 'method');

        if ($method === 'email' && $user->hasEmailMfa()) {
            if (!$this->otp->canResend($user, 'email')) {
                return back()->with('error', 'Attendez 60 secondes avant de renvoyer un code.');
            }
            $code = $this->otp->generate($user, 'email');
            try { Mail::to($user->email)->send(new MfaOtpMail($code, 'email')); } catch (\Throwable) {}
            return back()->with('code_sent', 'email');
        }

        if ($method === 'sms' && $user->hasSmsMfa()) {
            if (!$this->otp->canResend($user, 'sms')) {
                return back()->with('error', 'Attendez 60 secondes avant de renvoyer un code.');
            }
            $code = $this->otp->generate($user, 'sms');
            $this->sms->send($user->mfa_phone, 'Votre code ' . config('app.name') . ' : ' . $code);
            return back()->with('code_sent', 'sms');
        }

        return back();
    }

    public function challenge(Request $request): RedirectResponse
    {
        $userId = $request->session()->get('mfa_user_id');
        if (!$userId) return redirect()->route('login');

        if ($locked = $this->takeAttempt($userId)) return $locked;

        $user   = User::findOrFail($userId);
        $method = RequestText::get($request, 'method');
        $code   = RequestText::get($request, 'code');

        $verified = match ($method) {
            'totp'  => $user->hasTotp() && ($secret = $user->two_factor_secret) !== null && $this->acceptTotp($user, $secret, $code),
            'email' => $user->hasEmailMfa() && $this->otp->verify($user, 'email', $code),
            'sms'   => $user->hasSmsMfa() && $this->otp->verify($user, 'sms', $code),
            default => false,
        };

        if (!$verified) {
            return back()->withErrors(['code' => 'Code invalide ou expiré.']);
        }

        return $this->completeMfaLogin($request, $user);
    }

    public function challengeWebAuthn(Request $request): RedirectResponse
    {
        $userId = $request->session()->get('mfa_user_id');
        if (!$userId) return redirect()->route('login');

        if ($locked = $this->takeAttempt($userId)) return $locked;

        // Le defi est a usage unique : il est consomme des cette tentative, reussie ou non (un nouveau est emis a chaque affichage du formulaire)
        $challenge = $request->session()->pull('webauthn_assert_challenge');
        if (!$challenge) return back()->withErrors(['key' => 'Session expirée.']);

        $user      = User::findOrFail($userId);
        $assertion = json_decode(RequestText::get($request, 'assertion'), true);

        if (!is_array($assertion) || !$this->webAuthn->verifyAssertion($user, $assertion, $challenge)) {
            return back()->withErrors(['key' => 'Authentification par clé physique échouée.']);
        }

        return $this->completeMfaLogin($request, $user);
    }

    public function challengeRecoveryForm(Request $request): View|RedirectResponse
    {
        if (!$request->session()->has('mfa_user_id')) {
            return redirect()->route('login');
        }
        return view('auth.mfa-challenge-recovery');
    }

    public function challengeRecovery(Request $request): RedirectResponse
    {
        $request->validate(['code' => 'required|string']);

        $userId = $request->session()->get('mfa_user_id');
        if (!$userId) return redirect()->route('login');

        if ($locked = $this->takeAttempt($userId)) return $locked;

        $user        = User::findOrFail($userId);
        $stored      = $user->two_factor_recovery_codes;
        $storedCodes = json_decode($stored ?? '[]', true);
        $input       = strtolower(trim(preg_replace('/\s+/', '', $request->input('code'))));
        $hashed      = hash('sha256', $input);

        $found = false;
        foreach ($storedCodes as $i => $code) {
            if ($code !== null && $code === $hashed) {
                $storedCodes[$i] = null; // code utilisé - invalide pour la prochaine fois
                $found = true;
                break;
            }
        }

        // Le code n'est retire que si la liste n'a pas change depuis sa lecture : deux envois simultanes du meme code
        // ne passent donc pas tous les deux (meme principe que acceptTotp)
        $consumed = $found && User::whereKey($user->id)->where('two_factor_recovery_codes', $stored)
            ->update(['two_factor_recovery_codes' => json_encode($storedCodes)]) === 1;

        if (!$consumed) {
            return back()->withErrors(['code' => 'Code de récupération invalide ou déjà utilisé.']);
        }

        return $this->completeMfaLogin($request, $user);
    }

    private function mfaAttemptKey(int $userId): string
    {
        return "mfa-attempts:{$userId}";
    }

    /**
     * Compte l'essai avant de verifier le code, par compte (et non par IP : le lycee partage une adresse). Le compteur
     * est pris sous verrou : des codes envoyes en meme temps ne passent pas tous le controle. Un code accepte remet le
     * compteur a zero (completeMfaLogin). null = essai autorise.
     */
    private function takeAttempt(int $userId): ?RedirectResponse
    {
        $key = $this->mfaAttemptKey($userId);
        $attempts = Cache::lock("{$key}:lock", 5)->block(5, fn () => RateLimiter::hit($key, self::MFA_DECAY_SECONDS));
        if ($attempts <= self::MFA_MAX_ATTEMPTS) return null;

        $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);
        return back()->withErrors(['code' => "Trop de tentatives. Réessayez dans {$minutes} minute(s)."]);
    }

    /** Connexion apres un code accepte. Un compte desactive pendant le defi n'est pas connecte, meme le temps d'une page. */
    private function completeMfaLogin(Request $request, User $user): RedirectResponse
    {
        RateLimiter::clear($this->mfaAttemptKey($user->id));
        $remember = $request->session()->pull('mfa_remember', false);
        $request->session()->forget(['mfa_user_id', 'mfa_methods']);
        if (!$user->is_active) {
            return redirect()->route('login')->withErrors(['email' => 'Votre compte est désactivé.']);
        }
        Auth::login($user, $remember);
        $request->session()->regenerate();

        return redirect()->intended(route('reservations.index'));
    }

    private function logMethod(bool $enabled, string $method): void
    {
        ActivityLogger::log($enabled ? 'Double authentification activée' : 'Double authentification désactivée', ucfirst(self::METHOD_LABELS[$method]));
    }

    // ══════════════════════════════════════════════════════════════════
    // Kept for backward compat (old TOTP-only routes)
    // ══════════════════════════════════════════════════════════════════

    public function enableForm(Request $request): View
    {
        return $this->totpEnableForm($request);
    }

    public function enable(Request $request): RedirectResponse
    {
        return $this->totpEnable($request);
    }

    public function disable(Request $request): RedirectResponse
    {
        return $this->totpDisable($request);
    }

    /**
     * Code de l'application d'authentification valable et jamais utilise : le pas de temps accepte est retenu en une
     * seule requete conditionnelle, si bien que le meme code (ou un plus ancien) ne passe pas deux fois, meme envoye
     * deux fois en meme temps.
     */
    private function acceptTotp(User $user, string $secret, string $code): bool
    {
        $step = $this->totp->matchingStep($secret, $code);

        return $step !== null && User::whereKey($user->id)
            ->where(fn ($query) => $query->whereNull('two_factor_last_step')->orWhere('two_factor_last_step', '<', $step))
            ->update(['two_factor_last_step' => $step]) === 1;
    }
}
