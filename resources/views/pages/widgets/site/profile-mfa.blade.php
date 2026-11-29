{{-- Methodes de double authentification. Variable : $user --}}
<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <span><i class="bi bi-shield-lock me-1"></i> Double authentification (MFA)</span>
        @if($user->hasAnyMfa())
            <span class="badge bg-success"><i class="bi bi-shield-check me-1"></i>Activée</span>
        @else
            <span class="badge bg-secondary"><i class="bi bi-shield me-1"></i>Désactivée</span>
        @endif
    </div>
    <div class="card-body">
        @foreach(['mfa-totp-enabled'=>'Application TOTP activee.','mfa-totp-disabled'=>'Application TOTP desactivee.',
                  'mfa-email-enabled'=>'MFA par email activee.','mfa-email-disabled'=>'MFA par email desactivee.',
                  'mfa-sms-enabled'=>'MFA par SMS activee.','mfa-sms-disabled'=>'MFA par SMS desactivee.',
                  'mfa-webauthn-added'=>'Cle physique ajoutee.','mfa-webauthn-removed'=>'Cle physique supprimee.'] as $key => $msg)
            @if(session('status') === $key)
                <div class="alert alert-{{ str_contains($key,'disabled') || str_contains($key,'removed') ? 'warning' : 'success' }} alert-dismissible py-2">
                    <i class="bi bi-check-circle me-1"></i>{{ $msg }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
        @endforeach

        {{-- TOTP --}}
        <div class="d-flex align-items-start justify-content-between py-3 border-bottom">
            <div>
                <div class="fw-semibold small d-flex align-items-center gap-2">
                    <i class="bi bi-phone"></i> Application d'authentification (TOTP)
                    @if($user->hasTotp())
                        <span class="badge bg-success-subtle text-success border border-success-subtle">Actif</span>
                    @endif
                </div>
                <div class="text-muted" style="font-size:.78rem;">Google Authenticator, Aegis, Authy… Code generee toutes les 30 s.</div>
            </div>
            <div class="flex-shrink-0 ms-3">
                @if($user->hasTotp())
                    <div class="d-flex gap-1 flex-wrap">
                        <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse" data-bs-target="#totp-regen-form" title="Régénérer les codes de récupération">
                            <i class="bi bi-key"></i>
                        </button>
                        <button class="btn btn-sm btn-outline-danger" data-bs-toggle="collapse" data-bs-target="#totp-disable-form">
                            <i class="bi bi-shield-x"></i> Désactiver
                        </button>
                    </div>
                    <div class="collapse mt-2" id="totp-regen-form">
                        <p class="text-muted" style="font-size:.78rem;">Régénérer des codes de récupération (les anciens seront invalidés).</p>
                        <form method="POST" action="{{ route('mfa.recovery-codes.regenerate') }}">
                            @csrf
                            <input type="password" name="password" class="form-control form-control-sm mb-1" placeholder="Mot de passe" required style="max-width:200px;">
                            <button type="submit" class="btn btn-sm btn-outline-warning">
                                <i class="bi bi-arrow-repeat me-1"></i>Régénérer
                            </button>
                        </form>
                    </div>
                    <div class="collapse mt-2" id="totp-disable-form">
                        <form method="POST" action="{{ route('mfa.totp.disable') }}">
                            @csrf @method('DELETE')
                            <input type="password" name="password" class="form-control form-control-sm mb-1" placeholder="Mot de passe" required style="max-width:200px;">
                            <button type="submit" class="btn btn-sm btn-danger">Confirmer</button>
                        </form>
                    </div>
                @else
                    <a href="{{ route('mfa.totp.enable.form') }}" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-plus-circle"></i> Activer
                    </a>
                @endif
            </div>
        </div>

        {{-- Email OTP --}}
        <div class="d-flex align-items-start justify-content-between py-3 border-bottom">
            <div>
                <div class="fw-semibold small d-flex align-items-center gap-2">
                    <i class="bi bi-envelope"></i> Email (code OTP)
                    @if($user->hasEmailMfa())
                        <span class="badge bg-success-subtle text-success border border-success-subtle">Actif</span>
                    @endif
                </div>
                <div class="text-muted" style="font-size:.78rem;">Code a 6 chiffres envoye a {{ $user->email }}</div>
            </div>
            <div class="flex-shrink-0 ms-3">
                @if($user->hasEmailMfa())
                    <button class="btn btn-sm btn-outline-danger" data-bs-toggle="collapse" data-bs-target="#email-disable-form">
                        <i class="bi bi-shield-x"></i> Désactiver
                    </button>
                    <div class="collapse mt-2" id="email-disable-form">
                        <form method="POST" action="{{ route('mfa.email.disable') }}">
                            @csrf @method('DELETE')
                            <input type="password" name="password" class="form-control form-control-sm mb-1" placeholder="Mot de passe" required style="max-width:200px;">
                            <button type="submit" class="btn btn-sm btn-danger">Confirmer</button>
                        </form>
                    </div>
                @else
                    <form method="POST" action="{{ route('mfa.email.enable') }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-plus-circle"></i> Activer
                        </button>
                    </form>
                @endif
            </div>
        </div>

        {{-- SMS OTP --}}
        <div class="d-flex align-items-start justify-content-between py-3 border-bottom">
            <div>
                <div class="fw-semibold small d-flex align-items-center gap-2">
                    <i class="bi bi-chat-dots"></i> SMS (code OTP)
                    @if($user->hasSmsMfa())
                        <span class="badge bg-success-subtle text-success border border-success-subtle">Actif</span>
                    @endif
                </div>
                <div class="text-muted" style="font-size:.78rem;">
                    @if($user->hasSmsMfa())
                        Numero : {{ $user->mfa_phone }}
                    @else
                        Code envoye par SMS sur votre téléphone.
                    @endif
                </div>
            </div>
            <div class="flex-shrink-0 ms-3">
                @if($user->hasSmsMfa())
                    <button class="btn btn-sm btn-outline-danger" data-bs-toggle="collapse" data-bs-target="#sms-disable-form">
                        <i class="bi bi-shield-x"></i> Désactiver
                    </button>
                    <div class="collapse mt-2" id="sms-disable-form">
                        <form method="POST" action="{{ route('mfa.sms.disable') }}">
                            @csrf @method('DELETE')
                            <input type="password" name="password" class="form-control form-control-sm mb-1" placeholder="Mot de passe" required style="max-width:200px;">
                            <button type="submit" class="btn btn-sm btn-danger">Confirmer</button>
                        </form>
                    </div>
                @else
                    <a href="{{ route('mfa.sms.setup') }}" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-plus-circle"></i> Activer
                    </a>
                @endif
            </div>
        </div>

        {{-- WebAuthn --}}
        <div class="pt-3">
            <div class="fw-semibold small d-flex align-items-center gap-2 mb-2">
                <i class="bi bi-usb-symbol"></i> Cle physique (WebAuthn / FIDO2)
                @if($user->hasWebAuthn())
                    <span class="badge bg-success-subtle text-success border border-success-subtle">{{ count($user->webAuthnCredentials()) }} clé(s)</span>
                @endif
            </div>
            <div class="text-muted mb-2" style="font-size:.78rem;">YubiKey, Touch ID, Windows Hello, Face ID, etc.</div>

            @foreach($user->webAuthnCredentials() as $cred)
            <div class="d-flex align-items-center gap-2 mb-2 p-2" style="background:var(--body-bg);border-radius:6px;">
                <i class="bi bi-key text-muted"></i>
                <span style="font-size:.82rem;">{{ $cred['name'] ?? 'Cle' }}</span>
                <span class="text-muted" style="font-size:.72rem;">{{ substr($cred['created_at'] ?? '', 0, 10) }}</span>
                <form method="POST" action="{{ route('mfa.webauthn.remove', $cred['id']) }}" class="ms-auto d-inline">
                    @csrf @method('DELETE')
                    <input type="password" name="password" class="form-control form-control-sm" placeholder="Mot de passe" required style="max-width:150px;display:inline-block;width:auto;">
                    <button type="submit" class="btn btn-xs btn-outline-danger btn-sm"
                            onclick="return confirm('Supprimer cette cle ?')">
                        <i class="bi bi-trash"></i>
                    </button>
                </form>
            </div>
            @endforeach

            <a href="{{ route('mfa.webauthn.add') }}" class="btn btn-sm btn-outline-primary mt-1">
                <i class="bi bi-plus-circle me-1"></i> Ajouter une clé physique
            </a>
        </div>
    </div>
</div>
