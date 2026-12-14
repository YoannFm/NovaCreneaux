{{-- Pied de page configurable de l'administration (Parametres > Pied de page). La ligne de copyright qui suit reste fixe. --}}
@php($ncFooterItems = \App\Support\AdminFooter::visibleItems())
@if(!empty($ncFooterItems))
    <div class="mb-2">
        @foreach($ncFooterItems as $ncItem)
            <div style="{{ \App\Support\AdminFooter::style($ncItem) }}">
                @if($ncItem['type'] === 'link')
                    <a href="{{ $ncItem['url'] }}" target="_blank" rel="noopener"
                       style="color:inherit;text-decoration:underline;text-underline-offset:2px;">{{ $ncItem['text'] }}</a>
                @else
                    {{ $ncItem['text'] }}
                @endif
            </div>
        @endforeach
    </div>
@endif
