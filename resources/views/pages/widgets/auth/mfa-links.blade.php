{{-- Liens sous la double authentification : retour a la connexion, code de recuperation (si l'application est active) --}}
<div class="auth-links mt-3" style="gap:1.5rem;">
    <a href="{{ route('login') }}"><i class="bi bi-arrow-left me-1"></i>Retour à la connexion</a>
    @if(in_array('totp', $methods))
    <a href="{{ route('mfa.challenge.recovery.form') }}" style="color:var(--text-muted);">
        <i class="bi bi-key me-1"></i>Code de récupération
    </a>
    @endif
</div>
