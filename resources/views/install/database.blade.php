@extends('install.layout', ['step' => 'database'])
@section('title', 'Base de données')
@section('lead', 'Création des tables et des réglages de départ.')
@section('content')
@if($errors->any())
    <div class="installer-actions">
        <a href="{{ route('install.db-config') }}" class="btn-back"><i class="bi bi-arrow-left me-1"></i>Revoir les identifiants</a>
        <a href="{{ route('install.database') }}" class="btn btn-install"><i class="bi bi-arrow-clockwise me-1"></i>Réessayer</a>
    </div>
@else
    <div class="installer-done">
        <i class="bi bi-check-circle-fill"></i>
        <p class="fw-semibold fs-5 mt-2 mb-1">La base est prête</p>
        <p class="text-muted mb-0">Tables créées, avec les rôles Administrateur et Utilisateur et le menu du site.</p>
    </div>
    <div class="installer-actions justify-content-end">
        <a href="{{ route('install.site-config') }}" class="btn btn-install">Continuer <i class="bi bi-arrow-right ms-1"></i></a>
    </div>
@endif
@endsection
