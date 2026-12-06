@extends('install.layout', ['step' => 'admin'])
@section('title', 'Compte administrateur')
@section('lead', "Le premier compte, avec tous les droits. Dès sa création, l'installation est verrouillée et vous arrivez sur la page de connexion.")
@section('content')
<form method="POST" action="{{ route('install.admin.store') }}">
    @csrf
    <x-install.field name="name" label="Nom" :value="old('name')" autocomplete="name" required />
    <x-install.field name="email" label="Adresse e-mail" type="email" :value="old('email')" autocomplete="email" required />
    <div class="row g-3">
        <div class="col-sm-6"><x-install.field name="password" label="Mot de passe" type="password" autocomplete="new-password" minlength="8" hint="8 caractères au moins." required /></div>
        <div class="col-sm-6"><x-install.field name="password_confirmation" label="Confirmation" type="password" autocomplete="new-password" required /></div>
    </div>
    <div class="installer-actions justify-content-end">
        <button type="submit" class="btn btn-install">Créer le compte et terminer <i class="bi bi-check-lg ms-1"></i></button>
    </div>
</form>
@endsection
