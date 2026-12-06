@extends('layouts.admin')
@php $pageTitle = 'Journaux d\'activité'; @endphp
@section('content')


{{-- Filtres --}}
<div class="card mb-4">
    <div class="card-body">
        <form method="GET" action="{{ route('admin.logs.index') }}" class="row g-3 align-items-end">
            <div class="col-sm-2">
                <label class="form-label" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.7px;">Utilisateur</label>
                <input type="text" name="user" class="form-control" value="{{ $filters['user'] ?? '' }}" placeholder="Nom...">
            </div>
            <div class="col-sm-2">
                <label class="form-label" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.7px;">Adresse IP</label>
                <input type="text" name="ip" class="form-control font-monospace" value="{{ $filters['ip'] ?? '' }}" placeholder="203.0.113.7">
            </div>
            <div class="col-sm-2">
                <label class="form-label" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.7px;">Action</label>
                <select name="action" class="form-select">
                    <option value="">Toutes les actions</option>
                    @foreach($actions as $a)
                        <option value="{{ $a }}" @selected(($filters['action'] ?? null) === $a)>{{ $a }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-2">
                <label class="form-label" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.7px;">Du</label>
                <input type="date" name="from" class="form-control" value="{{ $filters['from'] ?? '' }}">
            </div>
            <div class="col-sm-2">
                <label class="form-label" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.7px;">Au</label>
                <input type="date" name="to" class="form-control" value="{{ $filters['to'] ?? '' }}">
            </div>
            <div class="col-sm-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-fill"><i class="bi bi-search"></i></button>
                <a href="{{ route('admin.logs.index') }}" class="btn btn-outline-secondary flex-fill"><i class="bi bi-x"></i></a>
            </div>
        </form>
    </div>
</div>

{{-- Tableau --}}
<div class="card">
    <div class="card-body p-0">

        <div class="d-flex align-items-center justify-content-between px-4 py-3"
             style="border-bottom:1px solid rgba(255,255,255,.06)">
            <span class="text-muted" style="font-size:.82rem;">{{ $logs->total() }} entrée(s)</span>
            @if($oldCount > 0)
            <form method="POST" action="{{ route('admin.logs.purge') }}"
                  onsubmit="return confirm('Supprimer {{ $oldCount }} entrée(s) de plus de {{ \App\Models\ActivityLog::KEEP_DAYS }} jours ?')">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-danger">
                    <i class="bi bi-trash me-1"></i> Purger &gt; {{ \App\Models\ActivityLog::KEEP_DAYS }} jours ({{ $oldCount }})
                </button>
            </form>
            @else
            <span class="text-muted" style="font-size:.78rem;">
                <i class="bi bi-check-circle me-1"></i> Aucune entrée de plus de {{ \App\Models\ActivityLog::KEEP_DAYS }} jours
            </span>
            @endif
        </div>

        <div class="table-responsive">
            <table class="table table-hover mb-0" style="font-size:.83rem;">
                <thead>
                    <tr style="border-bottom:1px solid rgba(255,255,255,.06);">
                        <th class="px-4 py-3 fw-semibold text-muted" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.7px;white-space:nowrap;">Date / Heure</th>
                        <th class="px-3 py-3 fw-semibold text-muted" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.7px;">Utilisateur</th>
                        <th class="px-3 py-3 fw-semibold text-muted" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.7px;">Action</th>
                        <th class="px-3 py-3 fw-semibold text-muted" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.7px;">Contexte</th>
                        <th class="px-3 py-3 fw-semibold text-muted" style="font-size:.72rem;text-transform:uppercase;letter-spacing:.7px;">IP</th>
                        <th class="px-3 py-3"><span class="visually-hidden">Détail</span></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($logs as $log)
                    @php
                        $action = $log->action;
                        // Rouge d'abord : « Connexion refusée » ou « Connexion bloquée » ne sont pas des reussites
                        $isRed   = (bool) preg_match('/refus|(?<!dé)bloqu|supprim|annul|Déconnexion/u', $action);
                        $isGreen = ! $isRed && preg_match('/^(Connexion|Inscription)/u', $action);
                        $badgeBg    = $isGreen ? 'var(--bs-success-bg-subtle)'  : ($isRed ? 'var(--bs-danger-bg-subtle)'  : 'var(--bs-secondary-bg)');
                        $badgeColor = $isGreen ? 'var(--bs-success-text-emphasis)' : ($isRed ? 'var(--bs-danger-text-emphasis)' : 'var(--bs-secondary-color)');
                    @endphp
                    <tr>
                        <td class="px-4 py-2 text-muted" style="white-space:nowrap;font-family:monospace;font-size:.78rem;">
                            {{ $log->created_at->format('d/m/Y H:i:s') }}
                        </td>
                        <td class="px-3 py-2 fw-medium" style="white-space:nowrap;">
                            @if($canOpen($log))
                                <a href="{{ route('admin.users.edit', $log->user_id) }}" title="Ouvrir la fiche du compte">{{ $log->user_name }}</a>
                            @else
                                {{ $log->user_name }}
                            @endif
                        </td>
                        <td class="px-3 py-2">
                            <span style="background:{{ $badgeBg }};color:{{ $badgeColor }};font-weight:600;font-size:.75rem;padding:.25rem .55rem;border-radius:3px;white-space:nowrap;">
                                {{ $action }}
                            </span>
                        </td>
                        <td class="px-3 py-2 text-muted" style="max-width:280px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="{{ $log->context }}">
                            {{ $log->context ?? '-' }}
                        </td>
                        <td class="px-3 py-2 text-muted" style="font-family:monospace;font-size:.78rem;white-space:nowrap;">
                            @if($log->ip_address)
                                <a href="{{ route('admin.logs.index', ['ip' => $log->ip_address]) }}" class="text-reset" title="Toute l'activité de cette adresse">{{ $log->ip_address }}</a>
                            @else
                                -
                            @endif
                        </td>
                        <td class="px-3 py-2 text-end">
                            <button type="button" class="btn btn-sm btn-link p-0 js-log-detail" data-template="log-detail-{{ $log->id }}"
                                    title="Voir le détail" aria-label="Voir le détail">
                                <i class="bi {{ $log->changes ? 'bi-eye-fill' : 'bi-eye' }}"></i>
                            </button>
                            <template id="log-detail-{{ $log->id }}">@include('admin.logs._detail')</template>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-5">
                            <i class="bi bi-journal-x d-block mb-2" style="font-size:2rem;opacity:.3;"></i>
                            Aucune activité enregistrée
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($logs->hasPages())
        <div class="px-4 py-3" style="border-top:1px solid rgba(255,255,255,.06)">
            {{ $logs->links() }}
        </div>
        @endif

    </div>
</div>
{{-- Detail d'une entree : le contenu vient du <template> de la ligne (deja echappe par Blade) --}}
<div class="modal fade" id="log-detail-modal" tabindex="-1" aria-labelledby="log-detail-title" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="log-detail-title"><i class="bi bi-eye me-1"></i> Détail de l'activité</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Fermer"></button>
            </div>
            <div class="modal-body" id="log-detail-body"></div>
        </div>
    </div>
</div>

@push('footer-scripts')
<script>
document.querySelectorAll('.js-log-detail').forEach(function (button) {
    button.addEventListener('click', function () {
        var body = document.getElementById('log-detail-body');
        body.replaceChildren(document.getElementById(button.dataset.template).content.cloneNode(true));
        bootstrap.Modal.getOrCreateInstance(document.getElementById('log-detail-modal')).show();
    });
});
</script>
@endpush
@endsection
