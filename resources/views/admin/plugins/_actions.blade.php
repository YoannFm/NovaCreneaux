{{-- Boutons d'une extension (liste et page de l'extension) : $plugin installee ou null, $entry du catalogue, $update (entree plus recente) ou null --}}
@if($plugin)
    @if($plugin->enabled)
        @if($plugin->settings() !== [])
            <a href="{{ route('admin.plugins.settings', $plugin->id) }}" class="btn btn-sm btn-outline-primary"><i class="bi bi-sliders"></i> Réglages</a>
        @endif
        <form method="POST" action="{{ route('admin.plugins.disable', $plugin->id) }}" class="d-inline">@csrf
            <button class="btn btn-sm btn-outline-secondary">Désactiver</button></form>
    @else
        @if($plugin->manifest !== null)
            <form method="POST" action="{{ route('admin.plugins.enable', $plugin->id) }}" class="d-inline">@csrf
                <button class="btn btn-sm btn-primary">Activer</button></form>
        @endif
        <form method="POST" action="{{ route('admin.plugins.destroy', $plugin->id) }}" class="d-inline"
              onsubmit="return confirm('Supprimer les fichiers de cette extension ? Ses tables de base de données sont conservées.')">@csrf @method('DELETE')
            <button class="btn btn-sm btn-outline-danger" title="Supprimer"><i class="bi bi-trash"></i></button></form>
    @endif
    @if($update)
        <form method="POST" action="{{ route('admin.plugins.install', $plugin->id) }}" class="d-inline">@csrf
            <button class="btn btn-sm btn-info">Mettre à jour</button></form>
    @endif
@elseif($entry)
    <form method="POST" action="{{ route('admin.plugins.install', $entry['id']) }}" class="d-inline">@csrf
        <button class="btn btn-sm btn-primary"><i class="bi bi-download"></i> Installer</button></form>
@endif
