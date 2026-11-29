{{-- Jetons d'API personnels (si l'API est ouverte a ce compte). Variable : $user --}}
@if($user->canUseApi())
    @include('profile.partials.api-tokens')
@endif
