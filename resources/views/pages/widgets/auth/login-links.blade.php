{{-- Liens sous le formulaire de connexion ; $options : forgot, register --}}
<div class="auth-links">
    @if($options['forgot'] && Route::has('password.request'))
        <a href="{{ route('password.request') }}">Mot de passe oublié ?</a>
    @else
        <span></span>
    @endif
    @if($options['register'] && setting('registration_open','0') === '1')
        <a href="{{ route('register') }}" class="main-link">Créer un compte &rarr;</a>
    @endif
</div>
