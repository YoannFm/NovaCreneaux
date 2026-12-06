{{-- Preferences de theme (clair, sombre, couleur d'accent). Variable : $user --}}
<div class="card">
    <div class="card-header"><i class="bi bi-palette me-1"></i> Préférences de thème</div>
    <div class="card-body">
        @if(session('status') === 'theme-updated')
            <div class="alert alert-success alert-dismissible">
                <i class="bi bi-check-circle me-1"></i> Préférences de thème mises à jour.
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif
        <form method="POST" action="{{ route('profile.theme') }}">
            @csrf @method('PATCH')
            <div class="mb-4">
                <label class="form-label fw-semibold">Couleur principale personnalisée</label>
                <div class="d-flex align-items-center gap-3 mt-1">
                    <input type="color" name="accent_color" id="accent_color"
                           class="form-control form-control-color"
                           value="{{ $user->accent_color ?: setting('theme_accent','#efb703') }}"
                           style="width:60px;height:38px;cursor:pointer;">
                    <input type="text" id="accent_hex" class="form-control font-monospace"
                           value="{{ $user->accent_color ?: setting('theme_accent','#efb703') }}"
                           maxlength="7" style="max-width:120px;">
                    @if($user->accent_color)
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="btn-reset-accent">
                        <i class="bi bi-arrow-counterclockwise me-1"></i> Réinitialiser
                    </button>
                    @endif
                </div>
                <div class="form-text">Laissez la valeur par défaut pour utiliser la couleur globale.</div>
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-lg me-1"></i> Enregistrer
            </button>
        </form>
    </div>
</div>

@push('footer-scripts')
<script>
(function () {
    const picker = document.getElementById('accent_color');
    const hex    = document.getElementById('accent_hex');
    const reset  = document.getElementById('btn-reset-accent');
    const defaultAccent = {{ \Illuminate\Support\Js::from(setting('theme_accent', '#efb703')) }};
    if (picker && hex) {
        picker.addEventListener('input', () => { hex.value = picker.value; });
        hex.addEventListener('input', () => {
            if (/^#[0-9a-fA-F]{6}$/.test(hex.value)) picker.value = hex.value;
        });
    }
    if (reset) {
        reset.addEventListener('click', () => {
            if (picker) picker.value = defaultAccent;
            if (hex)    hex.value    = defaultAccent;
            // mark as reset by setting the hidden name value to empty
            picker.name = '';
            const hidden = document.createElement('input');
            hidden.type = 'hidden'; hidden.name = 'accent_color'; hidden.value = '';
            picker.closest('form').appendChild(hidden);
            reset.disabled = true;
        });
    }
})();
</script>
@endpush
