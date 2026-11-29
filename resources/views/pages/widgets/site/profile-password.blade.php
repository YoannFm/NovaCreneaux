{{-- Changement du mot de passe. Variable : $user --}}
<div class="card">
    <div class="card-header"><i class="bi bi-key me-1"></i> Mot de passe</div>
    <div class="card-body">
        @if(session('status') === 'password-updated')
            <div class="alert alert-success alert-dismissible">
                <i class="bi bi-check-circle me-1"></i> Mot de passe mis à jour.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        <form method="POST" action="{{ route('password.update') }}">
            @csrf @method('PUT')
            <div class="mb-3">
                <label class="form-label">Mot de passe actuel</label>
                <input type="password" name="current_password" class="form-control @error('current_password','updatePassword') is-invalid @enderror" required>
                @error('current_password','updatePassword')<span class="invalid-feedback">{{ $message }}</span>@enderror
            </div>
            <div class="mb-3">
                <label class="form-label">Nouveau mot de passe</label>
                <input type="password" name="password" class="form-control @error('password','updatePassword') is-invalid @enderror" required>
                @error('password','updatePassword')<span class="invalid-feedback">{{ $message }}</span>@enderror
            </div>
            <div class="mb-4">
                <label class="form-label">Confirmer le nouveau mot de passe</label>
                <input type="password" name="password_confirmation" class="form-control" required>
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1"></i> Mettre a jour
            </button>
        </form>
    </div>
</div>
