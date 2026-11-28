<?php

namespace App\Plugins;

use App\Models\User;

/**
 * Blocs ajoutes au tableau de bord de l'administration par les extensions chargees (`PluginProvider::dashboardWidget`).
 * Chaque bloc n'est montre qu'a qui a sa permission ; un bloc qui plante est omis, le tableau de bord s'affiche.
 */
class PluginWidgets
{
    /** @var list<array{plugin: string, title: string, icon: string, view: string, permission: string, data: ?callable}> */
    private array $widgets = [];

    /** @param  string  $permission  cle complete (`id.cle`) ou Manifest::ADMIN_ONLY */
    public function add(string $pluginId, string $title, string $icon, string $view, string $permission, ?callable $data): void
    {
        $this->widgets[] = ['plugin' => $pluginId, 'title' => $title, 'icon' => $icon, 'view' => $view, 'permission' => $permission, 'data' => $data];
    }

    /** @return list<array{title: string, icon: string, html: string}> blocs visibles par ce compte, deja rendus */
    public function renderFor(User $user): array
    {
        $rendered = [];
        foreach ($this->widgets as $widget) {
            $allowed = $widget['permission'] === Manifest::ADMIN_ONLY ? $user->isAdmin() : $user->hasPermission($widget['permission']);
            if (! $allowed) {
                continue;
            }
            $html = PluginGuard::run($widget['plugin'], "bloc « {$widget['title']} »",
                fn () => view($widget['view'], $widget['data'] ? ($widget['data'])($user) : [])->render());
            if ($html !== null) {
                $rendered[] = ['title' => $widget['title'], 'icon' => $widget['icon'], 'html' => $html];
            }
        }

        return $rendered;
    }
}
