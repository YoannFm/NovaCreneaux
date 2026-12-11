{{-- Connexion / inscription avec un fournisseur externe (un bouton par fournisseur activé ; rien si aucun) --}}
@php($providers = \App\Support\SocialSettings::enabledProviders())
@if($providers !== [])
    @foreach($providers as $provider)
        <a href="{{ route('social.redirect', ['provider' => $provider]) }}" class="btn-auth btn-auth-outline">
            <i class="{{ \App\Support\SocialSettings::icon($provider) }}" style="color:{{ \App\Support\SocialSettings::color($provider) }}"></i>
            Continuer avec {{ \App\Support\SocialSettings::label($provider) }}
        </a>
    @endforeach
    @if(($options['separator'] ?? '') !== '')
        <div class="auth-separator">{{ $options['separator'] }}</div>
    @endif
@endif
