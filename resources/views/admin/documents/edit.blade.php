@extends('layouts.admin')
@php $pageTitle = 'Modèle : ' . $type->label; @endphp
@push('header-styles')
    <link rel="stylesheet" href="{{ asset('assets/documents/editor.css') }}?v={{ config('nova.version') }}">
@endpush
@section('content')
@php
    $kind = $type->kind;
    $allOfKind = ['mail' => 'tous les e-mails', 'pdf' => 'tous les PDF', 'page' => 'toutes les pages du site'][$kind];
@endphp

<div class="d-flex flex-wrap align-items-center gap-2 mb-3">
    <a href="{{ route('admin.documents.index') }}" class="small me-auto"><i class="bi bi-arrow-left"></i> Tous les modèles</a>
    @if($customized)
        <button type="submit" form="document-reset" class="btn btn-sm btn-outline-danger"
                onclick="return confirm('Revenir au modèle d\'origine ? Vos modifications de ce modèle seront perdues.')">
            <i class="bi bi-arrow-counterclockwise me-1"></i> Modèle d'origine
        </button>
    @endif
</div>
@if($customized)
    <form id="document-reset" method="POST" action="{{ route('admin.documents.destroy', $type->key) }}" class="d-none">@csrf @method('DELETE')</form>
@endif

<div id="document-editor">
    {{-- Barre principale : objet, annuler, mode, themes, enregistrer --}}
    <div class="card mb-2">
        <div class="card-body py-2 d-flex flex-wrap align-items-center gap-2">
            @if($type->kind === \App\Documents\DocumentType::MAIL)
                <label for="nc-subject" class="small fw-semibold mb-0">Objet</label>
                <input type="text" id="nc-subject" class="form-control form-control-sm nc-subject" maxlength="{{ \App\Documents\Design::SUBJECT_MAX }}" data-variable-target>
            @endif
            <div class="btn-group btn-group-sm" role="group" aria-label="Historique">
                <button type="button" class="btn btn-outline-secondary" data-command="undo" title="Annuler (Ctrl+Z)" aria-label="Annuler"><i class="bi bi-arrow-counterclockwise"></i></button>
                <button type="button" class="btn btn-outline-secondary" data-command="redo" title="Rétablir (Ctrl+Y)" aria-label="Rétablir"><i class="bi bi-arrow-clockwise"></i></button>
            </div>
            <div class="btn-group btn-group-sm" role="group" aria-label="Mode">
                <button type="button" class="btn btn-outline-secondary active" data-mode="edit"><i class="bi bi-pencil me-1"></i>Construire</button>
                <button type="button" class="btn btn-outline-secondary" data-mode="final"><i class="bi bi-eye me-1"></i>Aperçu</button>
            </div>
            @if($kind === \App\Documents\DocumentType::PAGE)
                {{-- Une page s'affiche sur ordinateur et sur telephone, en clair et en sombre : on la regarde dans chaque cas --}}
                <div class="btn-group btn-group-sm" role="group" aria-label="Écran">
                    <button type="button" class="btn btn-outline-secondary active" data-device="desktop" title="Ordinateur" aria-label="Ordinateur"><i class="bi bi-laptop"></i></button>
                    <button type="button" class="btn btn-outline-secondary" data-device="phone" title="Téléphone" aria-label="Téléphone"><i class="bi bi-phone"></i></button>
                </div>
                <div class="btn-group btn-group-sm" role="group" aria-label="Thème">
                    <button type="button" class="btn btn-outline-secondary active" data-theme-preview="light" title="Thème clair" aria-label="Thème clair"><i class="bi bi-sun"></i></button>
                    <button type="button" class="btn btn-outline-secondary" data-theme-preview="dark" title="Thème sombre" aria-label="Thème sombre"><i class="bi bi-moon"></i></button>
                </div>
            @endif
            <div class="dropdown">
                <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-palette me-1"></i>Thèmes</button>
                <div class="dropdown-menu nc-themes" data-themes></div>
            </div>
            <div class="dropdown">
                <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-three-dots me-1"></i>Plus</button>
                <div class="dropdown-menu">
                    @if($kind === \App\Documents\DocumentType::MAIL)
                        <button type="button" class="dropdown-item" data-command="test"><i class="bi bi-send me-2"></i>M'envoyer un essai</button>
                    @elseif($kind === \App\Documents\DocumentType::PDF)
                        <button type="button" class="dropdown-item" data-command="pdf"><i class="bi bi-file-earmark-pdf me-2"></i>Voir le PDF (exemples)</button>
                    @endif
                    <button type="button" class="dropdown-item" data-command="apply-all">
                        <i class="bi bi-files me-2"></i>Donner cette apparence à {{ $allOfKind }}
                    </button>
                    <div class="dropdown-divider"></div>
                    <button type="button" class="dropdown-item" data-command="export"><i class="bi bi-download me-2"></i>Exporter ce modèle</button>
                    <button type="button" class="dropdown-item" data-command="import"><i class="bi bi-upload me-2"></i>Importer un modèle...</button>
                </div>
            </div>
            <button type="button" class="btn btn-sm btn-outline-info" data-bs-toggle="collapse" data-bs-target="#nc-guide" aria-expanded="false" aria-controls="nc-guide">
                <i class="bi bi-question-circle me-1"></i>Comment ça marche ?
            </button>
            <span class="small text-muted ms-auto" data-status></span>
            <button type="button" class="btn btn-sm btn-primary" data-command="save"><i class="bi bi-save me-1"></i>Enregistrer</button>
        </div>
    </div>

    {{-- Guide : ouvert a la premiere visite (editor.js), puis par le bouton « Comment ça marche ? » --}}
    <div class="collapse" id="nc-guide">
        <div class="card mb-2">
            <div class="card-body small">
                <div class="row g-3">
                    <div class="col-md-6 col-xl-3">
                        <div class="fw-semibold mb-1"><span class="badge bg-primary me-1">1</span>Ajouter un bloc</div>
                        {{ $kind === 'page' ? 'La page' : 'Le document' }} est une pile de blocs (titre, texte, bouton, image...). Dans « Ajouter un bloc », cliquez sur un bloc pour l'ajouter sous celui qui est choisi, ou glissez-le à l'endroit voulu. Survolez un bloc pour savoir à quoi il sert.
                    </div>
                    <div class="col-md-6 col-xl-3">
                        <div class="fw-semibold mb-1"><span class="badge bg-primary me-1">2</span>Écrire et choisir</div>
                        Cliquez sur un texte du document pour l'écrire. Sélectionnez des mots, puis utilisez la barre au-dessus (gras, couleur, lien...). Cliquer sur un bloc le choisit : sa poignée le déplace, et ses réglages s'ouvrent à droite.
                    </div>
                    <div class="col-md-6 col-xl-3">
                        <div class="fw-semibold mb-1"><span class="badge bg-primary me-1">3</span>Régler</div>
                        À droite : les réglages du bloc choisi, rangés par groupes qui s'ouvrent d'un clic. Sans bloc choisi, ce sont ceux de tout le document (couleurs, police, marges). « Insérer une variable » ajoute une information remplie {{ $kind === 'page' ? 'à l\'affichage' : 'à l\'envoi' }}, comme le nom de la personne.
                    </div>
                    <div class="col-md-6 col-xl-3">
                        <div class="fw-semibold mb-1"><span class="badge bg-primary me-1">4</span>Vérifier et enregistrer</div>
                        « Aperçu » montre le résultat avec des exemples{{ $kind === 'mail' ? ' ; « Plus » vous envoie un essai' : ($kind === 'pdf' ? ' ; « Plus » ouvre un PDF d\'exemple' : '') }}. Les flèches annulent ou rétablissent. Rien ne change avant « Enregistrer », et « Modèle d'origine » remet tout comme au départ.
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Mise en forme du texte : agit sur le texte selectionne dans le document --}}
    <div class="nc-format card mb-2">
        <div class="card-body py-1 d-flex flex-wrap align-items-center gap-1">
            <button type="button" class="btn btn-sm btn-outline-secondary" data-format="bold" title="Gras (Ctrl+B)" aria-label="Gras"><i class="bi bi-type-bold"></i></button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-format="italic" title="Italique (Ctrl+I)" aria-label="Italique"><i class="bi bi-type-italic"></i></button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-format="underline" title="Souligné (Ctrl+U)" aria-label="Souligné"><i class="bi bi-type-underline"></i></button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-format="strikeThrough" title="Barré" aria-label="Barré"><i class="bi bi-type-strikethrough"></i></button>
            <label class="btn btn-sm btn-outline-secondary mb-0 nc-format-color" title="Couleur du texte sélectionné">
                <i class="bi bi-palette"></i><input type="color" data-format-color value="#d63939" aria-label="Couleur du texte sélectionné">
            </label>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-format="insertUnorderedList" title="Liste à puces" aria-label="Liste à puces"><i class="bi bi-list-ul"></i></button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-format="link" title="Lien" aria-label="Lien"><i class="bi bi-link-45deg"></i></button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-format="unlink" title="Retirer le lien" aria-label="Retirer le lien"><i class="bi bi-link"></i></button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-format="removeFormat" title="Effacer la mise en forme" aria-label="Effacer la mise en forme"><i class="bi bi-eraser"></i></button>
            <div class="dropdown">
                <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown"><i class="bi bi-braces me-1"></i>Insérer une variable</button>
                <div class="dropdown-menu nc-variables" data-variables></div>
            </div>
            <span class="small text-muted ms-2 d-none d-md-inline">Cliquez sur un texte du document pour l'écrire ; sélectionnez des mots pour les mettre en forme.</span>
        </div>
    </div>

    <div class="row g-2">
        <div class="col-lg-2 col-md-3 order-2 order-md-1">
            <div class="card nc-palette">
                <div class="card-header py-2 small fw-semibold">Ajouter un bloc</div>
                <div class="card-body p-2" data-palette></div>
                <div class="card-footer small text-muted py-2">Glissez un bloc dans le document, ou cliquez pour l'ajouter sous le bloc choisi.</div>
            </div>
        </div>
        <div class="col-lg-6 col-md-9 order-1 order-md-2">
            <div class="nc-canvas"><iframe title="Document en construction" data-canvas sandbox="allow-scripts allow-same-origin"></iframe></div>
        </div>
        <div class="col-lg-4 order-3">
            <div class="card nc-panel"><div class="card-body" data-panel></div></div>
        </div>
    </div>
    <div class="nc-toasts" data-toasts aria-live="polite"></div>
</div>

<script type="application/json" id="document-editor-config">@json($config)</script>
@endsection
@push('footer-scripts')
    <script src="{{ asset('assets/documents/editor.js') }}?v={{ config('nova.version') }}"></script>
@endpush
