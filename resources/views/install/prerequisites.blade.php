@extends('install.layout', ['step' => 'prerequisites'])
@section('title', 'Prérequis')
@section('lead', 'Le serveur doit avoir tout ce dont le site a besoin. Pour chaque point manquant, la marche à suivre est indiquée.')
@section('content')
<ul class="installer-list">
    @foreach($checks as $check)
        <li>
            <div class="installer-check">
                <span>{{ $check['name'] }}@if($check['detail'] ?? null) <span class="text-muted small">({{ $check['detail'] }})</span>@endif</span>
                <i class="bi {{ $check['passed'] ? 'bi-check-circle-fill' : 'bi-x-circle-fill' }}" aria-label="{{ $check['passed'] ? 'Correct' : 'Manquant' }}"></i>
            </div>
            @if(!$check['passed'] && ($check['hint'] ?? null))
                <div class="installer-hint">{{ $check['hint'] }}@if($check['command'] ?? null)<br><code>{{ $check['command'] }}</code>@endif</div>
            @endif
        </li>
    @endforeach
</ul>

@if($allPassed)
    <div class="installer-notice is-ok"><i class="bi bi-check-circle-fill"></i><div>Le serveur est prêt.</div></div>
@else
    <div class="installer-notice is-ko"><i class="bi bi-exclamation-triangle-fill"></i><div>Corrigez les points en rouge, puis vérifiez de nouveau. Après l'ajout d'une extension, redémarrez PHP ou le serveur web.</div></div>
@endif

<div class="installer-actions">
    <a href="{{ route('install.index') }}" class="btn-back"><i class="bi bi-arrow-left me-1"></i>Retour</a>
    @if($allPassed)
        <a href="{{ route('install.db-config') }}" class="btn btn-install">Continuer <i class="bi bi-arrow-right ms-1"></i></a>
    @else
        <a href="{{ route('install.prerequisites') }}" class="btn btn-install"><i class="bi bi-arrow-clockwise me-1"></i>Vérifier de nouveau</a>
    @endif
</div>
@endsection
