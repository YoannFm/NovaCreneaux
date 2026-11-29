{{-- Bandeau d'accueil : titre (variables permises) et message d'accueil de Parametres > Accueil ; $options : title --}}
<div class="home-hero">
    <h1>{{ $options['title'] }}</h1>
    @if(setting('home_message') && !empty(strip_tags(setting('home_message'))))
        <div style="opacity:.9;">{!! \App\Support\HtmlSanitizer::clean(setting('home_message')) !!}</div>
    @else
        <p>Bienvenue sur {{ setting('app_name','NovaCreneaux') }}. Réservez vos créneaux en quelques clics.</p>
    @endif
</div>
