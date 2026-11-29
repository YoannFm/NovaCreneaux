{{-- Connexion avec le compte de l'etablissement (affichee seulement si elle est configuree) --}}
@if(\App\Support\SsoSettings::enabled())
    <a href="{{ route('sso.redirect') }}" class="btn-auth btn-auth-outline">
        <i class="bi bi-building"></i> {{ \App\Support\SsoSettings::label() }}
    </a>
    @if($options['separator'] !== '')
        <div class="auth-separator">{{ $options['separator'] }}</div>
    @endif
@endif
