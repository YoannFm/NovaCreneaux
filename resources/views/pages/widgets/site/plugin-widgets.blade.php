{{-- Blocs des extensions (accueil ou profil, API 6). Variable : $pluginWidgets (PluginWidgets::renderFor). Sans bloc : rien. --}}
@foreach($pluginWidgets ?? [] as $widget)
<div class="card {{ $loop->last ? '' : 'mb-4' }}">
    <div class="card-header"><i class="bi {{ $widget['icon'] }} me-1"></i> {{ $widget['title'] }}</div>
    {{-- Rendu par la vue Blade de l'extension, qui echappe elle-meme ce qu'elle affiche --}}
    <div class="card-body">{!! $widget['html'] !!}</div>
</div>
@endforeach
