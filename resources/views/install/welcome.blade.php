@extends('install.layout', ['step' => 'welcome'])
@section('title', 'Bienvenue')
@section('lead', "Cet assistant installe NovaCreneaux en quelques minutes : il vérifie le serveur, prépare la base de données et crée le premier compte administrateur.")
@section('content')
<p class="fw-semibold mb-2">Munissez-vous de :</p>
<ul class="installer-list">
    <li><i class="bi bi-database me-2"></i>les identifiants d'une base MySQL ou MariaDB <strong>vide</strong> (serveur, nom, utilisateur, mot de passe) ;</li>
    <li><i class="bi bi-globe2 me-2"></i>l'adresse à laquelle le site sera ouvert, par exemple https://reservation.exemple.fr ;</li>
    <li><i class="bi bi-envelope me-2"></i>l'adresse e-mail et le mot de passe du premier administrateur.</li>
</ul>
<div class="installer-actions justify-content-end">
    <a href="{{ route('install.prerequisites') }}" class="btn btn-install">Commencer <i class="bi bi-arrow-right ms-1"></i></a>
</div>
@endsection
