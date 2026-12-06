@extends('install.layout', ['step' => 'database'])
@section('title', 'Base de données')
@section('lead', "Identifiants de la base MySQL ou MariaDB. Elle doit déjà exister et être vide : l'assistant y crée les tables.")
@section('content')
<form method="POST" action="{{ route('install.db-config.store') }}">
    @csrf
    <div class="row g-3">
        <div class="col-sm-8"><x-install.field name="db_host" label="Serveur" :value="old('db_host', 'localhost')" required /></div>
        <div class="col-sm-4"><x-install.field name="db_port" label="Port" :value="old('db_port', '3306')" inputmode="numeric" required /></div>
    </div>
    <x-install.field name="db_database" label="Nom de la base" :value="old('db_database', 'novacreneaux')" required />
    <div class="row g-3">
        <div class="col-sm-6"><x-install.field name="db_username" label="Utilisateur" :value="old('db_username', 'novacreneaux_user')" autocomplete="off" required /></div>
        <div class="col-sm-6"><x-install.field name="db_password" label="Mot de passe" type="password" autocomplete="off" /></div>
    </div>
    <div class="installer-notice is-info"><i class="bi bi-info-circle"></i><div>Ces valeurs sont enregistrées dans le fichier <code>.env</code> du site, après un essai de connexion.</div></div>
    <div class="installer-actions">
        <a href="{{ route('install.prerequisites') }}" class="btn-back"><i class="bi bi-arrow-left me-1"></i>Retour</a>
        <button type="submit" class="btn btn-install">Tester et continuer <i class="bi bi-arrow-right ms-1"></i></button>
    </div>
</form>
@endsection
