{{-- Etat d'une extension installee (liste et page de l'extension) --}}
@if($plugin->enabled)<span class="badge bg-success">Active</span>
@elseif($plugin->failure)<span class="badge bg-danger">En erreur</span>
@elseif($plugin->manifest === null)<span class="badge bg-danger">Invalide</span>
@else<span class="badge bg-secondary">Inactive</span>@endif
@if($plugin->manifest !== null && $plugin->signature === null)
    <span class="badge bg-warning text-dark" title="Installée sans archive signée">Non signée</span>
@endif
