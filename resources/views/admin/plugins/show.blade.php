{{-- Page d'une extension (PluginController::show) : $plugin installee ou null, $entry du catalogue ou null, $showcase (PluginShowcase::describe) --}}
@extends('layouts.admin')
@php
    $name = $plugin?->name() ?? $entry['name'];
    $pageTitle = 'Extensions - ' . $name;
    $description = $plugin?->manifest['description'] ?? $entry['description'] ?? '';
    $author = $entry['author'] ?? ($plugin?->manifest['authors'][0] ?? '');
    $permissions = $plugin ? $plugin->permissions() : $entry['permissions'];
@endphp

@push('header-styles')
<style>
    .plugin-carousel .carousel-item { aspect-ratio: 16 / 9; background: var(--light-bg); }
    .plugin-carousel.slide .carousel-item { transition-duration: .4s; }
    .plugin-carousel .carousel-item img { width: 100%; height: 100%; object-fit: contain; }
    .plugin-carousel .carousel-control-prev, .plugin-carousel .carousel-control-next { width: 3.5rem; }
    .plugin-carousel .carousel-control-prev-icon, .plugin-carousel .carousel-control-next-icon { background-color: rgba(0, 0, 0, .45); border-radius: 50%; background-size: 55%; width: 2.25rem; height: 2.25rem; }
    .plugin-carousel .carousel-indicators [data-bs-target] { background-color: var(--muted-text); }
    .plugin-text > :last-child { margin-bottom: 0; }
    .plugin-text h1, .plugin-text h2, .plugin-text h3 { font-size: 1rem; font-weight: 600; margin-top: 1rem; }
    .plugin-text img { max-width: 100%; }
    .plugin-notes h1, .plugin-notes h2, .plugin-notes h3 { font-size: .75rem; text-transform: uppercase; letter-spacing: .5px; color: var(--muted-text); margin-top: .75rem; }
    .plugin-release > summary { cursor: pointer; list-style-position: outside; }
</style>
@endpush

@section('content')

<a href="{{ route('admin.plugins.index') }}" class="small d-inline-block mb-3"><i class="bi bi-arrow-left"></i> Toutes les extensions</a>

<div class="card mb-4">
    <div class="card-body d-flex justify-content-between align-items-start gap-3 flex-wrap">
        <div>
            <div class="text-muted small mb-2">
                Version {{ $plugin?->version() ?? $entry['version'] }}@if($author), par {{ $author }}@endif
            </div>
            <p class="mb-2">{{ $description }}</p>
            <div class="d-flex gap-1 flex-wrap">
                @if($plugin)
                    @include('admin.plugins._status')
                @else
                    <span class="badge bg-secondary">Non installée</span>
                @endif
                @if($update)<span class="badge bg-info text-dark">Version {{ $update['version'] }} disponible</span>@endif
            </div>
            @if($plugin)
                @foreach($plugin->problems as $problem)<div class="text-danger small mt-2">{{ $problem }}</div>@endforeach
                @if($plugin->failure)<div class="text-danger small mt-2">Désactivée après une erreur : {{ $plugin->failure }}</div>@endif
            @endif
        </div>
        <div class="text-nowrap">
            @include('admin.plugins._actions')
        </div>
    </div>
</div>

@if($showcase['error'])
    <div class="alert alert-warning small"><i class="bi bi-exclamation-triangle me-1"></i> Présentation de la version {{ $entry['version'] }} indisponible : {{ $showcase['error'] }}</div>
@endif

<div class="row g-4">
    <div class="col-lg-8">
        @if($showcase['images'] > 0)
            <div id="plugin-carousel" class="carousel slide plugin-carousel card overflow-hidden mb-4" data-bs-ride="carousel" data-bs-interval="6000">
                @if($showcase['images'] > 1)
                    <div class="carousel-indicators">
                        @for($i = 1; $i <= $showcase['images']; $i++)
                            <button type="button" data-bs-target="#plugin-carousel" data-bs-slide-to="{{ $i - 1 }}" @class(['active' => $i === 1])
                                    @if($i === 1) aria-current="true" @endif aria-label="Image {{ $i }}"></button>
                        @endfor
                    </div>
                @endif
                <div class="carousel-inner">
                    @for($i = 1; $i <= $showcase['images']; $i++)
                        <div @class(['carousel-item', 'active' => $i === 1])>
                            <img src="{{ route('admin.plugins.image', [$id, $i]) }}" alt="{{ $name }} : image {{ $i }}" loading="{{ $i === 1 ? 'eager' : 'lazy' }}">
                        </div>
                    @endfor
                </div>
                @if($showcase['images'] > 1)
                    <button class="carousel-control-prev" type="button" data-bs-target="#plugin-carousel" data-bs-slide="prev">
                        <span class="carousel-control-prev-icon" aria-hidden="true"></span><span class="visually-hidden">Image précédente</span>
                    </button>
                    <button class="carousel-control-next" type="button" data-bs-target="#plugin-carousel" data-bs-slide="next">
                        <span class="carousel-control-next-icon" aria-hidden="true"></span><span class="visually-hidden">Image suivante</span>
                    </button>
                @endif
            </div>
        @endif

        <div class="card mb-4">
            <div class="card-header">À quoi sert cette extension ?</div>
            <div class="card-body plugin-text">
                @if($showcase['presentation'])
                    {!! \App\Support\SafeMarkdown::toHtml($showcase['presentation']) !!}
                @else
                    <p class="text-muted mb-0">{{ $description }}</p>
                @endif
            </div>
        </div>

        <div class="card">
            <div class="card-header">Notes de version</div>
            <div class="card-body">
                {{-- La derniere version ouverte, les precedentes repliees --}}
                @forelse($showcase['changelog'] as $release)
                    <details class="plugin-release {{ $loop->first ? '' : 'border-top pt-3 mt-3' }}" @if($loop->first) open @endif>
                        <summary class="h6 mb-2">
                            <span class="badge bg-secondary me-1">{{ $release['version'] }}</span> {{ $release['title'] }}
                        </summary>
                        <div class="plugin-text plugin-notes small">{!! \App\Support\SafeMarkdown::toHtml($release['notes']) !!}</div>
                    </details>
                @empty
                    <p class="text-muted mb-0">Cette extension ne fournit pas encore de notes de version.</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card mb-4">
            <div class="card-header">Permissions {{ $plugin ? 'ajoutées' : 'demandées' }}</div>
            <div class="card-body small">
                @forelse($permissions as $label)
                    <div><i class="bi bi-key me-1 text-muted"></i>{{ $label }}</div>
                @empty
                    <span class="text-muted">Aucune : réservée aux administrateurs ou sans page d'administration.</span>
                @endforelse
                <p class="text-muted mt-2 mb-0">Elles se donnent dans Admin > Rôles.</p>
            </div>
        </div>
        <div class="card">
            <div class="card-header">Informations</div>
            <div class="card-body small">
                <dl class="row mb-0">
                    <dt class="col-7 fw-normal text-muted">Identifiant</dt><dd class="col-5"><code>{{ $id }}</code></dd>
                    @if($plugin?->version())<dt class="col-7 fw-normal text-muted">Version installée</dt><dd class="col-5">{{ $plugin->version() }}</dd>@endif
                    @if($entry)<dt class="col-7 fw-normal text-muted">Version du catalogue</dt><dd class="col-5">{{ $entry['version'] }}</dd>@endif
                    @php $requires = $plugin?->manifest['requires_nova'] ?? $entry['requires_nova'] ?? null; @endphp
                    @if($requires)<dt class="col-7 fw-normal text-muted">NovaCreneaux minimum</dt><dd class="col-5">{{ $requires }}</dd>@endif
                    @if($entry)<dt class="col-7 fw-normal text-muted">Taille</dt><dd class="col-5 mb-0">{{ number_format($entry['size'] / 1024, 0, ',', ' ') }} Ko</dd>@endif
                </dl>
            </div>
        </div>
    </div>
</div>

@endsection
