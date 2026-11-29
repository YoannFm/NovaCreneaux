{{-- Saisie d'un code de recuperation de la double authentification --}}
<form method="POST" action="{{ route('mfa.challenge.recovery') }}">
    @csrf
    <div class="mb-4">
        <label for="code" class="form-label">Code de récupération</label>
        <input id="code" type="text" name="code"
               class="form-control font-monospace @error('code') is-invalid @enderror"
               placeholder="xxxxx-xxxxx"
               autocomplete="off" autofocus maxlength="20"
               style="letter-spacing:.1em; text-align:center;">
    </div>
    <button type="submit" class="btn-auth">
        <i class="bi bi-unlock"></i> Utiliser ce code
    </button>
</form>
