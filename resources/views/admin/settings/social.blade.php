@extends('layouts.admin')
@php
    use App\Support\SocialSettings;
    $pageTitle = 'Paramètres - Connexions externes';
    $field = fn (string $key, string $default = '') => old($key, $s[$key] ?? $default);
    // Console de chaque fournisseur ou declarer l'adresse de retour et recuperer l'identifiant et le secret
    $consoles = [
        'google'    => 'https://console.cloud.google.com/apis/credentials',
        'microsoft' => 'https://entra.microsoft.com (Microsoft Entra ID > Inscriptions d\'applications)',
        'discord'   => 'https://discord.com/developers/applications',
        'github'    => 'https://github.com/settings/developers (OAuth Apps)',
    ];
@endphp
@section('content')

<p class="text-muted mb-3">
    Permet de se connecter et de s'inscrire avec un compte Google, Microsoft, Discord ou GitHub, en plus du mot de passe
    et du compte de l'établissement. Chaque fournisseur est désactivé par défaut et s'active une fois son identifiant et
    son secret renseignés. Le compte du site est rattaché par l'adresse e-mail (seulement si le fournisseur l'a vérifiée) ;
    une adresse inconnue ne crée un compte que si les inscriptions sont ouvertes (Paramètres &gt; Authentification).
</p>

<div class="card">
    <div class="card-body">
        <form method="POST" action="{{ route('admin.settings.social.update') }}">
            @csrf

            @foreach(SocialSettings::PROVIDERS as $id => $meta)
                <div class="mb-4 pb-4 @if(!$loop->last) border-bottom @endif">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h6 class="fw-semibold mb-0">
                            <i class="{{ $meta['icon'] }} me-1" style="color:{{ $meta['color'] }}"></i> {{ $meta['label'] }}
                        </h6>
                        <div class="form-check form-switch mb-0">
                            <input class="form-check-input" type="checkbox" id="social_{{ $id }}_enabled" name="social_{{ $id }}_enabled" value="1"
                                   style="width:2.5rem;height:1.25rem;cursor:pointer;" @checked($field('social_'.$id.'_enabled', '0') === '1')>
                            <label class="form-check-label visually-hidden" for="social_{{ $id }}_enabled">Activer {{ $meta['label'] }}</label>
                        </div>
                    </div>
                    <div class="row gx-3">
                        <div class="mb-3 col-md-6">
                            <label class="form-label" for="social_{{ $id }}_client_id">Identifiant du client</label>
                            <input type="text" name="social_{{ $id }}_client_id" id="social_{{ $id }}_client_id" autocomplete="off"
                                   class="form-control @error('social_'.$id.'_client_id') is-invalid @enderror" value="{{ $field('social_'.$id.'_client_id') }}">
                            @error('social_'.$id.'_client_id')<span class="invalid-feedback">{{ $message }}</span>@enderror
                        </div>
                        <div class="mb-3 col-md-6">
                            <label class="form-label">Secret du client</label>
                            @include('admin.settings._secret_input', ['name' => 'social_'.$id.'_client_secret'])
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="social_{{ $id }}_callback">Adresse de retour à déclarer auprès de {{ $meta['label'] }}</label>
                            <input type="text" id="social_{{ $id }}_callback" class="form-control font-monospace"
                                   value="{{ route('social.callback', ['provider' => $id]) }}" readonly>
                            <div class="form-text">Console : <code>{{ $consoles[$id] ?? '' }}</code></div>
                        </div>
                    </div>
                </div>
            @endforeach

            <div class="mt-2">
                <button type="submit" class="btn btn-primary"><i class="bi bi-save me-1"></i> Enregistrer</button>
            </div>
        </form>
    </div>
</div>
@endsection
