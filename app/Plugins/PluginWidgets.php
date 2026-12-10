<?php

namespace App\Plugins;

use App\Models\User;

/**
 * Blocs ajoutes par les extensions chargees : tableau de bord de l'administration (`PluginProvider::dashboardWidget`),
 * accueil et profil des comptes connectes (`homeWidget`, `profileWidget`, API 6), fiche d'un compte dans
 * l'administration (`userPageWidget`, API 7). Un bloc n'est montre qu'a qui a sa permission (aucune : tous ceux qui
 * voient la page) ; un bloc qui plante, ou qui n'a rien a montrer, est omis.
 */
class PluginWidgets
{
    public const DASHBOARD = 'dashboard';
    public const HOME = 'home';
    public const PROFILE = 'profile';
    public const USER = 'user';

    /** @var list<array{plugin: string, place: string, title: string, icon: string, view: string, permission: ?string, data: ?callable}> */
    private array $widgets = [];

    /** @param  ?string  $permission  cle complete (`id.cle`), Manifest::ADMIN_ONLY, ou null pour tous */
    public function add(string $pluginId, string $place, string $title, string $icon, string $view, ?string $permission, ?callable $data): void
    {
        $this->widgets[] = ['plugin' => $pluginId, 'place' => $place, 'title' => $title, 'icon' => $icon, 'view' => $view,
            'permission' => $permission, 'data' => $data];
    }

    /**
     * Blocs de la page `$place` que `$viewer` a le droit de voir, deja rendus. Les variables de chaque vue sont
     * calculees sur `$subject` : le compte affiche (fiche d'un utilisateur, place USER), sinon `$viewer` lui-meme.
     *
     * @return list<array{title: string, icon: string, html: string}>
     */
    public function renderFor(User $viewer, string $place = self::DASHBOARD, ?User $subject = null): array
    {
        $subject ??= $viewer;
        $rendered = [];
        foreach ($this->widgets as $widget) {
            if ($widget['place'] !== $place || ! PluginPermission::allows($viewer, $widget['permission'])) {
                continue;
            }
            $html = PluginGuard::run($widget['plugin'], "bloc « {$widget['title']} »",
                fn () => view($widget['view'], $widget['data'] ? ($widget['data'])($subject) : [])->render());
            // Une vue vide (astuces masquees par la personne, rien de neuf) ne laisse pas de carte vide
            if ($html !== null && trim($html) !== '') {
                $rendered[] = ['title' => $widget['title'], 'icon' => $widget['icon'], 'html' => $html];
            }
        }

        return $rendered;
    }
}
