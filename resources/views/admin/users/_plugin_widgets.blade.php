{{-- Blocs ajoutes par les extensions sur la fiche d'un compte (API 7, PluginWidgets::USER), calcules sur $user affiche.
     Pleine largeur : un calendrier ou des tendances ont besoin de place. --}}
@php($pluginUserWidgets = app(\App\Plugins\PluginWidgets::class)->renderFor(auth()->user(), \App\Plugins\PluginWidgets::USER, $user))
@if($pluginUserWidgets !== [])
<div class="row g-3 mb-4">
    @foreach($pluginUserWidgets as $widget)
    <div class="col-12">
        <div class="card h-100">
            <div class="card-header">
                <h5 class="card-title mb-0"><i class="bi {{ $widget['icon'] }} me-2"></i>{{ $widget['title'] }}</h5>
            </div>
            {{-- Rendu par la vue Blade de l'extension, qui echappe elle-meme ce qu'elle affiche --}}
            <div class="card-body">{!! $widget['html'] !!}</div>
        </div>
    </div>
    @endforeach
</div>
@endif
