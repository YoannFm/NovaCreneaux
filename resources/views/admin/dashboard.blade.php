@extends('layouts.admin')
@php $pageTitle = 'Tableau de bord'; @endphp
@section('content')

<style>
.card { transition: box-shadow .15s, transform .1s; }
.card:hover { box-shadow: 0 4px 20px rgba(0,0,0,.15); transform: translateY(-2px); }
</style>

@if($scheduler)
    @include('admin.update._scheduler_warning')
@endif

@if($newVersion)
<div class="alert alert-info d-flex flex-wrap align-items-center gap-2" role="status">
    <i class="bi bi-cloud-download"></i>
    <span>La version <strong>{{ $newVersion }}</strong> de NovaCreneaux est disponible.</span>
    <a href="{{ route('admin.update.index') }}" class="btn btn-sm btn-primary ms-auto">Voir la mise à jour</a>
</div>
@endif

@if($cards !== [])
<div class="row g-3 mb-4">
    @foreach($cards as $s)
    <div class="col-6 col-md-4 col-xl">
        <a href="{{ $s['route'] }}" style="text-decoration:none;color:inherit;">
        <div class="card">
            <div class="card-body">
                <div class="row">
                    <div class="col mt-0">
                        <h5 class="card-title">{{ $s['label'] }}</h5>
                    </div>
                    <div class="col-auto">
                        <div class="stat text-{{ $s['color'] }} h3">
                            <i class="bi bi-{{ $s['icon'] }}"></i>
                        </div>
                    </div>
                </div>
                <h1 class="mt-1 mb-3">{{ $s['value'] }}</h1>
            </div>
        </div>
        </a>
    </div>
    @endforeach
</div>
@endif

@if($widgets !== [])
{{-- Blocs des extensions au-dessus des dernieres reservations : la liste, longue, ne les repousse pas en bas de page --}}
<div class="row g-3 {{ $recent !== null ? 'mb-4' : '' }}">
    @foreach($widgets as $widget)
    <div class="col-12 col-xl-6">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="bi {{ $widget['icon'] }} me-2"></i>{{ $widget['title'] }}</h5>
            </div>
            {{-- Rendu par la vue Blade de l'extension, qui echappe elle-meme ce qu'elle affiche --}}
            <div class="card-body">{!! $widget['html'] !!}</div>
        </div>
    </div>
    @endforeach
</div>
@endif

@if($recent !== null)
<div class="card">
    <div class="card-header">
        <h5 class="card-title mb-0"><i class="bi bi-clock-history me-2"></i>Dernières réservations</h5>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Utilisateur</th>
                        <th>{{ \App\Support\Customization::get('group_label') }}</th>
                        <th>Ressource</th>
                        <th>Créneau</th>
                        <th>Date</th>
                        <th>Réservé le</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($recent as $r)
                <tr>
                    <td><strong>{{ $r->user->name }}</strong></td>
                    <td class="text-muted">{{ $r->user->classe ?? '-' }}</td>
                    <td>{{ $r->slot->resource->name ?? '-' }}</td>
                    <td>{{ $r->slot->name ?? '-' }}</td>
                    <td>{{ $r->reservation_date->format('d/m/Y') }}</td>
                    <td class="text-muted">{{ $r->created_at->format('d/m/Y H:i') }}</td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center py-4 text-muted">
                        <i class="bi bi-calendar-x" style="font-size:1.5rem;opacity:.4"></i>
                        <p class="mt-2 mb-0">Aucune réservation.</p>
                    </td>
                </tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif

@if($cards === [] && $recent === null && $widgets === [])
<p class="text-muted">Utilisez le menu pour accéder aux pages de l'administration qui vous sont ouvertes.</p>
@endif

@endsection
