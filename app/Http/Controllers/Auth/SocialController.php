<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Auth\Concerns\StartsMfaChallenge;
use App\Http\Controllers\Controller;
use App\Services\Social\SocialException;
use App\Services\Social\SocialLogin;
use App\Support\RequestText;
use App\Support\SocialSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;

/**
 * Connexion / inscription avec un fournisseur externe (Google, Microsoft, Discord, GitHub). Chaque fournisseur est
 * desactive par defaut ; la connexion par mot de passe et par l'etablissement restent possibles.
 */
class SocialController extends Controller
{
    use StartsMfaChallenge;

    private const SESSION_KEY = 'social_attempt';

    public function __construct(private SocialLogin $social) {}

    public function redirect(Request $request, string $provider): RedirectResponse
    {
        if (!SocialSettings::enabled($provider)) {
            return $this->fail("Cette façon de se connecter n'est pas disponible.");
        }

        try {
            $state = ['provider' => $provider, 'state' => Str::random(40), 'verifier' => Str::random(64)];
            $url = $this->social->driver($provider)->redirectUrl(route('social.callback', ['provider' => $provider]), $state);
        } catch (SocialException $e) {
            return $this->fail($e->getMessage());
        }
        $request->session()->put(self::SESSION_KEY, $state);

        return redirect()->away($url);
    }

    public function callback(Request $request, string $provider): RedirectResponse
    {
        $state = $request->session()->pull(self::SESSION_KEY);
        if (!is_array($state) || ($state['provider'] ?? null) !== $provider || !hash_equals($state['state'], RequestText::get($request, 'state'))) {
            return $this->fail('La connexion a expiré. Recommencez.');
        }
        if (!SocialSettings::enabled($provider)) {
            return $this->fail("Cette façon de se connecter n'est pas disponible.");
        }

        try {
            $identity = $this->social->driver($provider)->identity($request, route('social.callback', ['provider' => $provider]), $state);
            $user = $this->social->user($identity);
        } catch (SocialException $e) {
            return $this->fail($e->getMessage());
        }

        if ($user->hasAnyMfa()) {
            return $this->startMfaChallenge($request, $user, false);
        }
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('reservations.index'));
    }

    private function fail(string $message): RedirectResponse
    {
        return redirect()->route('login')->withErrors(['email' => $message]);
    }
}
