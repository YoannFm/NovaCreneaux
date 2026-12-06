@extends('layouts.admin')
@php
    $pageTitle = 'Mise à jour';
    $release = $status['release'];
@endphp

@push('header-styles')
<style>
    .update-changelog { max-height: 24rem; overflow: auto; }
    .update-changelog h1, .update-changelog h2, .update-changelog h3 { font-size: 1rem; font-weight: 600; }
    .update-changelog > :last-child { margin-bottom: 0; }
    .update-version { color: var(--accent-text); }
    .update-new-badge { background: var(--accent); color: var(--on-solid); }
    /* Les onglets tiennent sur la carte qui les suit */
    .update-tab-card { border-top-left-radius: 0; border-top-right-radius: 0; }
</style>
@endpush

@push('footer-scripts')
<script>
(function () {
    var csrf = document.querySelector('meta[name="csrf-token"]').content;

    function show(feedback, type, text) {
        feedback.className = 'alert alert-' + type + ' mt-3';
        feedback.textContent = text;
    }

    // Onglet de l'adresse (#sauvegardes apres une action sur les sauvegardes, lien "Revenir a la version precedente")
    function openTab(id) {
        var tab = document.getElementById(id + '-tab');
        if (tab) { bootstrap.Tab.getOrCreateInstance(tab).show(); }
    }
    if (location.hash) { openTab(location.hash.slice(1)); }
    document.querySelectorAll('[data-open-tab]').forEach(function (link) {
        link.addEventListener('click', function (event) { event.preventDefault(); openTab(link.getAttribute('href').slice(1)); });
    });
    document.querySelectorAll('[data-bs-toggle="tab"]').forEach(function (tab) {
        tab.addEventListener('shown.bs.tab', function () { history.replaceState(null, '', tab.dataset.bsTarget); loadNotes(); });
    });

    // Notes de la version installee : demandees a GitHub par le serveur, seulement quand l'onglet s'ouvre
    var notes = document.querySelector('[data-notes-url]');
    function loadNotes() {
        if (!notes || notes.dataset.loaded || !notes.closest('.tab-pane').classList.contains('active')) { return; }
        notes.dataset.loaded = '1';
        fetch(notes.dataset.notesUrl, { headers: { 'Accept': 'text/html' } })
            .then(function (response) { if (!response.ok) { throw new Error(); } return response.text(); })
            .then(function (html) { notes.innerHTML = html; })
            .catch(function () { notes.innerHTML = '<p class="text-muted mb-0">Les notes ne sont pas disponibles pour l\'instant.</p>'; });
    }
    loadNotes();

    function post(url) {
        var data = new FormData();
        var backup = document.getElementById('backup-database');
        if (backup) { data.append('backup_database', backup.checked ? '1' : '0'); }
        var restoreDatabase = document.getElementById('restore-database');
        if (restoreDatabase) { data.append('restore_database', restoreDatabase.checked ? '1' : '0'); }

        return fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, body: data })
            .then(function (response) {
                return response.json().catch(function () { return {}; }).then(function (body) {
                    if (!response.ok) { throw new Error(body.message || 'Erreur ' + response.status); }
                    return body;
                });
            });
    }

    // data-update-route : une ou plusieurs etapes enchainees (separees par une virgule)
    document.querySelectorAll('[data-update-route]').forEach(function (button) {
        button.addEventListener('click', function () {
            var question = button.dataset.confirm;
            var restoreDatabase = document.getElementById('restore-database');
            if (button.dataset.confirmDatabase && restoreDatabase && restoreDatabase.checked) { question = button.dataset.confirmDatabase; }
            if (question && !confirm(question)) { return; }
            var steps = button.dataset.updateRoute.split(',');
            var feedback = button.closest('.card-body').querySelector('[data-update-feedback]');
            document.querySelectorAll('[data-update-route]').forEach(function (b) { b.disabled = true; });
            show(feedback, 'info', button.dataset.wait || 'Veuillez patienter, ne fermez pas cette page...');

            steps.reduce(function (chain, url) {
                return chain.then(function () { return post(url); }).then(function (body) { show(feedback, 'info', body.message); });
            }, Promise.resolve())
                .then(function () { window.location.reload(); })
                .catch(function (error) {
                    show(feedback, 'danger', error.message);
                    document.querySelectorAll('[data-update-route]').forEach(function (b) { b.disabled = false; });
                });
        });
    });
})();
</script>
@endpush

@section('content')
@php
    // Onglet ouvert d'office : sauvegardes apres une action sur elles, mise a jour s'il y a quelque chose a faire, sinon les notes
    $hasUpdateTab = $status['has_update'] || $status['pending'];
    $activeTab = session()->hasAny(['backup_success', 'backup_error']) || $errors->any() ? 'sauvegardes'
        : ($hasUpdateTab ? 'mise-a-jour' : 'version-installee');
    $tabs = array_filter([
        'mise-a-jour' => $hasUpdateTab ? ['bi-cloud-arrow-down', 'Mise à jour'] : null,
        'version-installee' => ['bi-journal-text', 'Notes de la v' . $status['current']],
        'sauvegardes' => ['bi-database', 'Sauvegardes'],
        'retour-arriere' => $status['backup'] ? ['bi-clock-history', 'Revenir en arrière'] : null,
    ]);
@endphp

@if($scheduler)
    @include('admin.update._scheduler_warning')
@endif

@unless($status['signing_configured'])
    <div class="alert alert-danger">
        <i class="bi bi-shield-exclamation me-1"></i>
        <strong>Mises à jour désactivées.</strong> La clé publique de signature n'est pas configurée
        (<code>update_public_key</code> dans <code>config/nova.php</code>), la clé <code>update_public_key_mldsa</code>
        est mal recopiée, ou l'extension PHP <code>sodium</code> est absente.
        Sans elle, le site ne peut pas vérifier qu'une archive vient bien de vous.
    </div>
@endunless

<div class="card shadow mb-4">
    <div class="card-body d-flex justify-content-between align-items-start flex-wrap gap-3">
        @if($status['has_update'] && !$status['pending'])
            <div>
                <div class="text-muted small">Version installée : v{{ $status['current'] }}</div>
                <div class="d-flex align-items-center flex-wrap gap-2">
                    <span class="display-6 fw-bold update-version">v{{ $release['version'] }}</span>
                    <span class="badge update-new-badge">Nouvelle version</span>
                </div>
                @if($release['published_at'])
                    <div class="text-muted small">Publiée le {{ \Illuminate\Support\Carbon::parse($release['published_at'])->translatedFormat('j F Y') }}</div>
                @endif
            </div>
        @else
            <div>
                <div class="text-muted small">Version installée</div>
                <div class="display-6 fw-bold update-version">v{{ $status['current'] }}</div>
                @if(!$status['pending'] && !$status['error'])
                    @if($release)
                        <div class="small text-success fw-semibold"><i class="bi bi-check-circle-fill me-1"></i>Vous utilisez la dernière version.</div>
                    @else
                        <div class="small text-muted">Aucune version n'a encore été publiée sur GitHub.</div>
                    @endif
                @endif
            </div>
        @endif
        <div class="text-md-end">
            <form method="POST" action="{{ route('admin.update.check') }}">
                @csrf
                <button type="submit" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-arrow-repeat me-1"></i> Vérifier les mises à jour
                </button>
            </form>
            <div class="text-muted small mt-2">
                Dernière vérification : {{ \Illuminate\Support\Carbon::parse($status['checked_at'])->translatedFormat('j F Y à H:i') }}
            </div>
        </div>
        @if($status['error'])
            <div class="alert alert-danger w-100 mb-0"><i class="bi bi-wifi-off me-1"></i> {{ $status['error'] }}</div>
        @endif
    </div>
</div>

<ul class="nav nav-tabs" role="tablist">
    @foreach($tabs as $id => [$icon, $label])
        <li class="nav-item" role="presentation">
            <button type="button" class="nav-link @if($id === $activeTab) active @endif" id="{{ $id }}-tab" data-bs-toggle="tab"
                    data-bs-target="#{{ $id }}" role="tab" aria-controls="{{ $id }}" aria-selected="{{ $id === $activeTab ? 'true' : 'false' }}">
                <i class="bi {{ $icon }} me-1"></i>{{ $label }}
            </button>
        </li>
    @endforeach
</ul>

<div class="tab-content">
    @if($hasUpdateTab)
        <div class="tab-pane fade @if($activeTab === 'mise-a-jour') show active @endif" id="mise-a-jour" role="tabpanel" aria-labelledby="mise-a-jour-tab">
            <div class="card shadow update-tab-card mb-4"><div class="card-body">
                @if($status['pending'] && !empty($status['pending']['error']))
                    <div class="alert alert-danger">
                        <i class="bi bi-x-octagon me-1"></i>
                        <strong>La mise à jour vers la version {{ $status['pending']['to'] }} n'a pas abouti.</strong>
                        Les fichiers sont installés mais la base de données n'a pas été entièrement mise à jour. Le site reste en maintenance pour les visiteurs.
                        <div class="small mt-2 text-break"><code>{{ $status['pending']['error'] }}</code></div>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-primary" data-update-route="{{ route('admin.update.finalize') }}">
                            <i class="bi bi-arrow-repeat me-1"></i> Réessayer
                        </button>
                        @if($status['backup'])
                            <a href="#retour-arriere" class="btn btn-outline-danger" data-open-tab><i class="bi bi-arrow-counterclockwise me-1"></i> Revenir à la version précédente</a>
                        @endif
                    </div>

                @elseif($status['pending'])
                    <div class="alert alert-warning">
                        <i class="bi bi-exclamation-triangle me-1"></i>
                        <strong>Mise à jour à finaliser.</strong> Les fichiers de la version {{ $status['pending']['to'] }} sont installés, mais les
                        migrations et le nettoyage des caches ne sont pas terminés. Le site reste en maintenance pour les visiteurs.
                    </div>
                    <button type="button" class="btn btn-primary" data-update-route="{{ route('admin.update.finalize') }}">
                        <i class="bi bi-check2-circle me-1"></i> Terminer la mise à jour
                    </button>

                @else
                    <h2 class="h6 mb-3">Nouveautés de la version {{ $release['version'] }}</h2>
                    @if(trim($release['changelog']) !== '')
                        <div class="update-changelog border rounded p-3 mb-3">{!! \App\Support\SafeMarkdown::toHtml($release['changelog']) !!}</div>
                    @endif

                    <p class="small text-muted">
                        <i class="bi bi-info-circle me-1"></i>
                        Les fichiers remplacés sont sauvegardés automatiquement, et la base l'est aussi juste avant l'installation (case ci-dessous).
                        Les migrations ne sont pas réversibles : la sauvegarde de la base est ce qui permet de revenir en arrière.
                        Le site passe en maintenance quelques instants pour les visiteurs.
                    </p>

                    @if($status['downloaded'])
                        <p>L'archive est téléchargée. Elle sera vérifiée de nouveau (signature) avant l'installation.</p>
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" id="backup-database" checked>
                            <label class="form-check-label" for="backup-database">Sauvegarder la base de données avant l'installation (recommandé)</label>
                        </div>
                        <button type="button" class="btn btn-primary" data-update-route="{{ route('admin.update.install') }},{{ route('admin.update.finalize') }}"
                                data-confirm="Installer la version {{ $release['version'] }} maintenant ? Le site passe en maintenance pendant l'opération."
                                data-wait="Installation en cours (une à deux minutes)... Ne fermez pas cette page.">
                            <i class="bi bi-box-arrow-in-down me-1"></i> Installer la version {{ $release['version'] }}
                        </button>
                    @else
                        <button type="button" class="btn btn-primary" data-update-route="{{ route('admin.update.download') }}"
                                data-wait="Téléchargement et vérification de la signature..." @disabled(!$status['signing_configured'])>
                            <i class="bi bi-cloud-download me-1"></i> Télécharger la version {{ $release['version'] }}
                        </button>
                    @endif
                @endif

                <div class="d-none" data-update-feedback></div>
                <p class="small text-muted mt-4 mb-0">Seules les archives signées par la clé du projet sont installées.</p>
            </div></div>
        </div>
    @endif

    <div class="tab-pane fade @if($activeTab === 'version-installee') show active @endif" id="version-installee" role="tabpanel" aria-labelledby="version-installee-tab">
        <div class="card shadow update-tab-card mb-4"><div class="card-body" data-notes-url="{{ route('admin.update.notes') }}">
            <p class="text-muted mb-0"><span class="spinner-border spinner-border-sm me-2" aria-hidden="true"></span>Chargement des notes de la version {{ $status['current'] }}...</p>
        </div></div>
    </div>

    <div class="tab-pane fade @if($activeTab === 'sauvegardes') show active @endif" id="sauvegardes" role="tabpanel" aria-labelledby="sauvegardes-tab">
        @include('admin.update._backups')
    </div>

    @if($status['backup'])
        @php($databaseBackup = $status['database_backup'])
        <div class="tab-pane fade" id="retour-arriere" role="tabpanel" aria-labelledby="retour-arriere-tab">
            <div class="card shadow update-tab-card mb-4"><div class="card-body">
                <p class="small text-muted mb-2">
                    Sauvegarde des fichiers : <code>{{ $status['backup']['name'] }}</code>.
                    Par défaut, seuls <strong>les fichiers</strong> de la version précédente sont remis ; la base de données garde les changements
                    de la mise à jour.
                </p>
                @if($databaseBackup)
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="restore-database">
                        <label class="form-check-label" for="restore-database">
                            Restaurer aussi la base de données sauvegardée avant la mise à jour
                            (<code>{{ $databaseBackup['name'] }}</code>, {{ \Illuminate\Support\Carbon::parse($databaseBackup['created_at'])->translatedFormat('j F Y à H:i') }})
                        </label>
                    </div>
                    <p class="small text-muted">
                        <i class="bi bi-exclamation-triangle me-1"></i>
                        Avec la base, tout ce qui a été enregistré depuis cette sauvegarde est <strong>perdu</strong> (réservations, comptes, réglages),
                        et tout le monde est déconnecté.
                    </p>
                @else
                    <p class="small text-muted mb-2">Aucune sauvegarde de la base n'est associée à cette mise à jour : seule la restauration des fichiers est possible.</p>
                @endif
                <button type="button" class="btn btn-outline-danger btn-sm" data-update-route="{{ route('admin.update.restore') }}"
                        data-confirm="Restaurer les fichiers de la version précédente ? La base de données reste telle quelle."
                        data-confirm-database="Restaurer les fichiers ET la base de données d'avant la mise à jour ? Tout ce qui a été enregistré depuis sera perdu.">
                    <i class="bi bi-arrow-counterclockwise me-1"></i> Revenir à la version précédente
                </button>
                <div class="d-none" data-update-feedback></div>
            </div></div>
        </div>
    @endif
</div>
@endsection
