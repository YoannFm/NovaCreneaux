@extends('layouts.admin')
@php
    use App\Support\AdminFooter;
    $pageTitle = 'Paramètres - Pied de page';
@endphp
@section('content')

<p class="text-muted mb-3">
    Ajoute vos propres lignes au bas des pages de l'administration (un lien ou un texte), avec leur couleur, leur
    alignement et leur mise en forme. Elles s'affichent au-dessus de la ligne de copyright, qui ne change pas.
    Laisser la liste vide n'affiche que cette ligne.
</p>

@if($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('admin.settings.footer.update') }}">
            @csrf

            <div data-nc-footer-list>
                @foreach($items as $i => $item)
                    @include('admin.settings._footer_item_row', ['i' => $i, 'item' => $item])
                @endforeach
            </div>

            <p class="text-muted small" data-nc-footer-empty @style(['display:none' => count($items) > 0])>
                Aucune ligne pour l'instant.
            </p>

            <div class="d-flex justify-content-between align-items-center mt-2">
                <button type="button" class="btn btn-outline-primary btn-sm" data-nc-footer-add
                        @disabled(count($items) >= AdminFooter::MAX_ITEMS)>
                    <i class="bi bi-plus-lg me-1"></i> Ajouter une ligne
                </button>
                <span class="text-muted small">{{ AdminFooter::MAX_ITEMS }} lignes au maximum.</span>
            </div>

            <div class="mt-3">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Enregistrer</button>
            </div>
        </form>
    </div>
</div>

<template data-nc-footer-template>
    @include('admin.settings._footer_item_row', ['i' => '__INDEX__', 'item' => AdminFooter::blank()])
</template>

@push('footer-scripts')
<script>
(function () {
    const list     = document.querySelector('[data-nc-footer-list]');
    const template = document.querySelector('[data-nc-footer-template]');
    const addBtn   = document.querySelector('[data-nc-footer-add]');
    const empty    = document.querySelector('[data-nc-footer-empty]');
    const max      = {{ AdminFooter::MAX_ITEMS }};
    let counter    = {{ count($items) }};

    function refresh() {
        const rows = list.querySelectorAll('[data-nc-row]');
        if (empty) empty.style.display = rows.length ? 'none' : '';
        if (addBtn) addBtn.disabled = rows.length >= max;
    }

    function wire(row) {
        const type    = row.querySelector('[data-nc-type]');
        const urlWrap = row.querySelector('[data-nc-url-wrap]');
        const swatch  = row.querySelector('[data-nc-swatch]');
        const color   = row.querySelector('[data-nc-color]');

        function toggleUrl() { urlWrap.style.display = type.value === 'link' ? '' : 'none'; }
        type.addEventListener('change', toggleUrl);
        toggleUrl();

        swatch.addEventListener('input', () => { color.value = swatch.value; });
        row.querySelector('[data-nc-color-clear]').addEventListener('click', () => { color.value = ''; swatch.value = '#888888'; });

        row.querySelector('[data-nc-remove]').addEventListener('click', () => { row.remove(); refresh(); });
        row.querySelector('[data-nc-up]').addEventListener('click', () => {
            const prev = row.previousElementSibling;
            if (prev && prev.hasAttribute('data-nc-row')) list.insertBefore(row, prev);
        });
        row.querySelector('[data-nc-down]').addEventListener('click', () => {
            const next = row.nextElementSibling;
            if (next && next.hasAttribute('data-nc-row')) list.insertBefore(next, row);
        });
    }

    list.querySelectorAll('[data-nc-row]').forEach(wire);

    if (addBtn) addBtn.addEventListener('click', () => {
        if (list.querySelectorAll('[data-nc-row]').length >= max) return;
        const html = template.innerHTML.replace(/__INDEX__/g, counter++);
        const frag = document.createElement('div');
        frag.innerHTML = html.trim();
        const row = frag.firstElementChild;
        list.appendChild(row);
        wire(row);
        refresh();
    });

    refresh();
})();
</script>
@endpush
@endsection
