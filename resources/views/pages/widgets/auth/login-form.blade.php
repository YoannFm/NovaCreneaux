{{-- Formulaire de connexion ; $options : remember (case « Se souvenir de moi »), button (texte du bouton) --}}
<form method="POST" action="{{ route('login') }}">
    @csrf

    <div class="mb-3">
        <label for="email" class="form-label">Adresse email</label>
        <input id="email" type="email" name="email"
               class="form-control @error('email') is-invalid @enderror"
               value="{{ old('email') }}"
               required autofocus autocomplete="username"
               placeholder="{{ \App\Support\Customization::get('email_placeholder') }}">
    </div>

    <div class="mb-4">
        <label for="password" class="form-label">Mot de passe</label>
        <input id="password" type="password" name="password"
               class="form-control @error('password') is-invalid @enderror"
               required autocomplete="current-password"
               placeholder="••••••••">
    </div>

    @if($options['remember'])
        <div class="form-check mb-4">
            <input id="remember_me" type="checkbox" class="form-check-input" name="remember">
            <label for="remember_me" class="form-check-label">Se souvenir de moi</label>
        </div>
    @endif

    <button type="submit" class="btn-auth">
        <i class="bi bi-box-arrow-in-right"></i> {{ $options['button'] }}
    </button>
</form>
