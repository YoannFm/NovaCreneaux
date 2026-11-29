{{-- Demande du lien pour choisir un nouveau mot de passe ; $options : button --}}
<form method="POST" action="{{ route('password.email') }}">
    @csrf

    <div class="mb-4">
        <label for="email" class="form-label">Adresse email</label>
        <input id="email" type="email" name="email"
               class="form-control @error('email') is-invalid @enderror"
               value="{{ old('email') }}"
               required autofocus autocomplete="username"
               placeholder="{{ \App\Support\Customization::get('email_placeholder') }}">
    </div>

    <button type="submit" class="btn-auth">
        <i class="bi bi-envelope"></i> {{ $options['button'] }}
    </button>
</form>
