{{-- Liens des extensions dans le menu du compte (plugin.json, account_menu). $mobile : menu du telephone. --}}
@foreach(app(\App\Plugins\PluginManager::class)->accountMenu() as $item)
    @if(Route::has($item['route']))
        @if($mobile)
            <a href="{{ route($item['route']) }}" class="mobile-user-link"><i class="bi {{ $item['icon'] }}"></i> {{ $item['label'] }}</a>
        @else
            <li><a class="dropdown-item" href="{{ route($item['route']) }}"><i class="bi {{ $item['icon'] }}"></i> {{ $item['label'] }}</a></li>
        @endif
    @endif
@endforeach
