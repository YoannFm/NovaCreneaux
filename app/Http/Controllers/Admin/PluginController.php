<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Plugins\Catalog;
use App\Plugins\Plugin;
use App\Plugins\PluginException;
use App\Plugins\PluginInstaller;
use App\Plugins\PluginManager;
use App\Plugins\PluginSettings;
use App\Plugins\PluginShowcase;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Extensions : liste, catalogue, installation, activation (reservee aux administrateurs : une extension est du code). */
class PluginController extends Controller
{
    public function __construct(private PluginManager $plugins, private Catalog $catalog, private PluginInstaller $installer) {}

    public function index()
    {
        $catalog = $this->catalog->get();
        $installed = $this->plugins->all();

        return view('admin.plugins.index', [
            'installed' => $installed,
            'catalog' => $catalog,
            'available' => array_diff_key($catalog['plugins'], $installed),
            'updates' => array_filter($catalog['plugins'], fn (array $entry) => $this->isUpdate($entry, $installed[$entry['id']] ?? null)),
            'signingConfigured' => $this->catalog->signingConfigured(),
            'unsignedAllowed' => (bool) config('nova.plugins.allow_unsigned'),
            'apiVersion' => PluginManager::API_VERSION,
        ]);
    }

    /** Page d'une extension, installee ou du catalogue : carrousel, presentation, notes de version, actions. */
    public function show(string $plugin, PluginShowcase $showcase)
    {
        $installed = $this->plugins->find($plugin);
        $entry = $this->catalog->get()['plugins'][$plugin] ?? null;
        abort_if($installed === null && $entry === null, 404);

        return view('admin.plugins.show', [
            'id' => $plugin,
            'plugin' => $installed,
            'entry' => $entry,
            'update' => $entry && $this->isUpdate($entry, $installed) ? $entry : null,
            'showcase' => $showcase->describe($plugin),
        ]);
    }

    /** Image du carrousel, servie par le site (adresse sans extension de fichier, voir DocumentImages). */
    public function image(string $plugin, int $image, PluginShowcase $showcase)
    {
        $found = $showcase->image($plugin, $image) ?? abort(404);

        return response()->file($found['path'], ['Content-Type' => $found['mime'], 'Cache-Control' => 'private, max-age=3600']);
    }

    public function refresh(): RedirectResponse
    {
        $catalog = $this->catalog->get(true);

        return $catalog['error'] ? back()->with('error', $catalog['error']) : back()->with('success', 'Catalogue actualisé.');
    }

    public function install(string $plugin): RedirectResponse
    {
        $entry = $this->catalog->get()['plugins'][$plugin] ?? null;
        if ($entry === null) {
            return back()->with('error', "Cette extension n'est pas dans le catalogue.");
        }

        return $this->attempt(function () use ($entry) {
            @set_time_limit(180);
            $installed = $this->installer->install($entry);

            return "{$installed->name()} {$installed->version()} installée. Activez-la pour l'utiliser.";
        });
    }

    public function enable(string $plugin): RedirectResponse
    {
        return $this->attempt(function () use ($plugin) {
            $this->plugins->enable($plugin);

            return 'Extension activée.';
        });
    }

    public function disable(string $plugin): RedirectResponse
    {
        return $this->attempt(function () use ($plugin) {
            $this->plugins->disable($plugin);

            return 'Extension désactivée.';
        });
    }

    /** Reglages declares dans plugin.json : seulement pour une extension active (son code les lit). */
    public function settings(string $plugin, PluginSettings $settings)
    {
        $loaded = $this->withSettings($plugin);
        if ($loaded === null) {
            return $this->settingsUnavailable();
        }

        return view('admin.plugins.settings', ['plugin' => $loaded, 'values' => $settings->values($loaded)]);
    }

    public function updateSettings(Request $request, string $plugin, PluginSettings $settings): RedirectResponse
    {
        $loaded = $this->withSettings($plugin);
        if ($loaded === null) {
            return $this->settingsUnavailable();
        }

        $validation = $settings->validation($loaded);
        $validated = $request->validate($validation['rules'], [], $validation['attributes']);
        $settings->save($loaded, $validated['settings'] ?? []);

        return redirect()->route('admin.plugins.settings', $loaded->id)->with('success', 'Réglages enregistrés.');
    }

    public function destroy(string $plugin): RedirectResponse
    {
        return $this->attempt(function () use ($plugin) {
            $this->plugins->delete($plugin);

            return "Extension supprimée. Ses tables de base de données ont été conservées.";
        });
    }

    private function isUpdate(array $entry, ?Plugin $installed): bool
    {
        return $installed?->version() !== null && version_compare($entry['version'], $installed->version(), '>');
    }

    private function settingsUnavailable(): RedirectResponse
    {
        return redirect()->route('admin.plugins.index')->with('error', "Cette extension n'est pas active ou n'a pas de réglages.");
    }

    private function withSettings(string $id): ?Plugin
    {
        $plugin = $this->plugins->loaded($id);

        return $plugin !== null && $plugin->settings() !== [] ? $plugin : null;
    }

    private function attempt(callable $action): RedirectResponse
    {
        try {
            return redirect()->route('admin.plugins.index')->with('success', $action());
        } catch (PluginException $e) {
            return redirect()->route('admin.plugins.index')->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('admin.plugins.index')->with('error', 'Erreur inattendue : ' . $e->getMessage());
        }
    }
}
