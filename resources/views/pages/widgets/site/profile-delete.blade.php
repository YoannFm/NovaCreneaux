{{-- Suppression de son compte (si Parametres le permet, jamais pour un administrateur) --}}
@if(setting('allow_account_deletion','1') === '1' && !auth()->user()->is_admin)
<div class="card border-danger">
    <div class="card-header text-danger"><i class="bi bi-exclamation-triangle me-1"></i> Zone de danger</div>
    <div class="card-body">
        <p class="text-muted small mb-3">La suppression de votre compte est irreversible. Toutes vos donnees seront perdues.</p>
        <button type="button" class="btn btn-danger btn-sm" data-bs-toggle="modal" data-bs-target="#deleteModal">
            <i class="bi bi-trash me-1"></i> Supprimer mon compte
        </button>
    </div>
</div>

<div class="modal fade" id="deleteModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title text-danger"><i class="bi bi-exclamation-triangle me-1"></i> Supprimer le compte</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <p>Etes-vous certain de vouloir supprimer votre compte ? Cette action est irreversible.</p>
                <form method="POST" action="{{ route('profile.destroy') }}" id="delete-form">
                    @csrf @method('DELETE')
                    <div class="mb-3">
                        <label class="form-label">Confirmez votre mot de passe</label>
                        <input type="password" name="password"
                               class="form-control @error('password','userDeletion') is-invalid @enderror"
                               placeholder="Votre mot de passe" required>
                        @error('password','userDeletion')<span class="invalid-feedback">{{ $message }}</span>@enderror
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Annuler</button>
                <button type="submit" form="delete-form" class="btn btn-danger">
                    <i class="bi bi-trash me-1"></i> Supprimer définitivement
                </button>
            </div>
        </div>
    </div>
</div>
@endif
