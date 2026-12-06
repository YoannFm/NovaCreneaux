@extends('install.layout', ['step' => 'site'])
@section('title', 'Votre site')
@section('lead', 'Le nom affiché partout sur le site, son adresse et son fuseau horaire. Tout se change ensuite dans Paramètres.')
@section('content')
<form method="POST" action="{{ route('install.site-config.store') }}">
    @csrf
    <x-install.field name="app_name" label="Nom du site" :value="old('app_name', 'NovaCreneaux')" maxlength="100" required />
    <x-install.field name="app_url" label="Adresse du site" type="url" :value="old('app_url', url('/'))" hint="Celle que tapent les visiteurs, sans / à la fin. Elle sert aux liens des e-mails." required />

    <div class="mb-3">
        <label class="form-label" for="install-timezone">Fuseau horaire</label>
        <select id="install-timezone" name="timezone" class="form-select">
            @php $current = old('timezone', 'Europe/Paris'); @endphp
            @foreach(timezone_identifiers_list() as $tz)
                <option value="{{ $tz }}" @selected($tz === $current)>{{ str_replace('_', ' ', $tz) }}</option>
            @endforeach
        </select>
    </div>

    <fieldset class="mb-3">
        <legend class="form-label">Inscriptions</legend>
        <div class="installer-choices">
            @foreach(['0' => ['Fermées', 'Les comptes sont créés par l\'administration (import CSV, ajout).'], '1' => ['Ouvertes', 'Chacun peut créer son compte depuis la page de connexion.']] as $value => [$label, $help])
                <label class="installer-choice">
                    <input type="radio" name="registration_open" value="{{ $value }}" @checked(old('registration_open', '0') === (string) $value)>
                    <strong>{{ $label }}</strong>
                    <small>{{ $help }}</small>
                </label>
            @endforeach
        </div>
    </fieldset>

    <div class="installer-actions justify-content-end">
        <button type="submit" class="btn btn-install">Continuer <i class="bi bi-arrow-right ms-1"></i></button>
    </div>
</form>
@endsection
