{{--
    Icone de l'onglet : le logo du site s'il y en a un, sinon l'icone de NovaCreneaux. `fixed` (assistant
    d'installation) n'interroge pas les reglages : la base n'est pas encore configuree. Lecture protegee par rescue()
    pour les pages d'erreur, qui s'affichent meme sans base.
--}}
@php
    $favicon = empty($fixed) ? rescue(fn () => \App\Support\SiteLogo::url(), null, false) : null;
@endphp
<link rel="icon" href="{{ $favicon ?? asset('favicon.svg') }}"@if(!$favicon) type="image/svg+xml"@endif>
