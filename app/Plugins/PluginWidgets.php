<?php

namespace App\Plugins;

use App\Models\User;

/**
 * Blocs ajoutes par les extensions chargees : tableau de bord de l'administration (`PluginProvider::dashboardWidget`),
 * accueil et profil des comptes connectes (`homeWidget`, `profileWidget`, API 6). Un bloc n'est montre qu'a qui a sa
 * permission (aucune : tous ceux qui voient la page) ; un bloc qui plante, ou qui n'a rien a montrer, est omis.
 */
class PluginWidgets
{
    public const DASHBOARD = 'dashboard';
    public const HOME = 'home';
    public const PROFILE = 'profile';

    /** @var list<array{plugin: string, place: string, title: string, icon: string, view: string, permission: ?string, data: ?callable}> */
    private array $widgets = [];

    /** @param  ?string  $permission  cle complete (`id.cle`), Manifest::ADMIN_ONLY, ou null pour tous */
    public function add(string $pluginId, string $place, string $title, string $icon, string $view, ?string $permission, ?callable $data): void
    {
        $this->widgets[] = ['plugin' => $pluginId, 'place' => $place, 'title' => $title, 'icon' => $icon, 'view' => $view,
            'permission' => $permission, 'data' => $data];
    }

    /** @return list<array{title: string, icon: string, html: string}> blocs de cette page visibles par ce compte, deja rendus */
    public function renderFor(User $user, string $place = self::DASHBOARD): array
    {
        $rendered = [];
        foreach ($this->widgets as $widget) {
            if ($widget['place'] !== $place || ! PluginPermission::allows($user, $widget['permission'])) {
                continue;
            }
            $html = PluginGuard::run($widget['plugin'], "bloc « {$widget['title']} »",
                fn () => view($widget['view'], $widget['data'] ? ($widget['data'])($user) : [])->render());
            // Une vue vide (astuces masquees par la personne, rien de neuf) ne laisse pas de carte vide
            if ($html !== null && trim($html) !== '') {
                $rendered[] = ['title' => $widget['title'], 'icon' => $widget['icon'], 'html' => $html];
            }
        }

        return $rendered;
    }
}
