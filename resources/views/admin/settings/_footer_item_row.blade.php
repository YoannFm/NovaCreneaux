{{-- Une ligne de l'editeur du pied de page. $i est l'index (ou __INDEX__ dans le gabarit JS). --}}
<div class="border rounded p-3 mb-3" data-nc-row>
    <div class="row gx-2 gy-2 align-items-end">
        <div class="col-6 col-md-2">
            <label class="form-label small mb-1">Type</label>
            <select name="items[{{ $i }}][type]" class="form-select form-select-sm" data-nc-type>
                <option value="text" @selected($item['type'] === 'text')>Texte</option>
                <option value="link" @selected($item['type'] === 'link')>Lien</option>
            </select>
        </div>
        <div class="col-6 col-md-4">
            <label class="form-label small mb-1">Texte affiché</label>
            <input type="text" name="items[{{ $i }}][text]" class="form-control form-control-sm"
                   maxlength="{{ \App\Support\AdminFooter::TEXT_MAX }}" value="{{ $item['text'] }}">
        </div>
        <div class="col-8 col-md-4" data-nc-url-wrap @style(['display:none' => $item['type'] !== 'link'])>
            <label class="form-label small mb-1">Adresse du lien</label>
            <input type="text" name="items[{{ $i }}][url]" class="form-control form-control-sm"
                   maxlength="{{ \App\Support\AdminFooter::URL_MAX }}" placeholder="https://..." value="{{ $item['url'] }}">
        </div>
        <div class="col-4 col-md-2">
            <label class="form-label small mb-1">Alignement</label>
            <select name="items[{{ $i }}][align]" class="form-select form-select-sm">
                <option value="left" @selected($item['align'] === 'left')>Gauche</option>
                <option value="center" @selected($item['align'] === 'center')>Centre</option>
                <option value="right" @selected($item['align'] === 'right')>Droite</option>
            </select>
        </div>
    </div>
    <div class="row gx-2 gy-2 mt-1 align-items-center">
        <div class="col-auto">
            <label class="form-label small mb-1 d-block">Taille</label>
            <select name="items[{{ $i }}][size]" class="form-select form-select-sm">
                <option value="sm" @selected($item['size'] === 'sm')>Petit</option>
                <option value="md" @selected($item['size'] === 'md')>Normal</option>
                <option value="lg" @selected($item['size'] === 'lg')>Grand</option>
            </select>
        </div>
        <div class="col-auto">
            <div class="form-check">
                <input type="checkbox" class="form-check-input" id="footer-bold-{{ $i }}"
                       name="items[{{ $i }}][bold]" value="1" @checked($item['bold'])>
                <label class="form-check-label small" for="footer-bold-{{ $i }}"><strong>Gras</strong></label>
            </div>
        </div>
        <div class="col-auto">
            <div class="form-check">
                <input type="checkbox" class="form-check-input" id="footer-italic-{{ $i }}"
                       name="items[{{ $i }}][italic]" value="1" @checked($item['italic'])>
                <label class="form-check-label small" for="footer-italic-{{ $i }}"><em>Italique</em></label>
            </div>
        </div>
        <div class="col-auto d-flex align-items-center gap-1">
            <label class="form-label small mb-0 me-1">Couleur</label>
            <input type="color" class="form-control form-control-sm form-control-color" data-nc-swatch
                   value="{{ $item['color'] ?: '#888888' }}" title="Choisir une couleur">
            <input type="hidden" name="items[{{ $i }}][color]" value="{{ $item['color'] }}" data-nc-color>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-nc-color-clear title="Couleur par défaut">
                <i class="bi bi-eraser"></i>
            </button>
        </div>
        <div class="col text-end">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-nc-up title="Monter"><i class="bi bi-arrow-up"></i></button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-nc-down title="Descendre"><i class="bi bi-arrow-down"></i></button>
            <button type="button" class="btn btn-sm btn-outline-danger" data-nc-remove title="Supprimer"><i class="bi bi-trash"></i></button>
        </div>
    </div>
</div>
