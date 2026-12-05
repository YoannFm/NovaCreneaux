<?php

namespace App\Plugins;

use App\Models\User;

/**
 * Astuces declarees par les extensions chargees (`PluginProvider::tip`, API 6) : « Le saviez-vous ? ». Le site les
 * tient a disposition ; une extension d'affichage (Astuces) les montre. Une extension declare ainsi les siennes sans
 * dependre de celle qui les affiche : sans elle, rien ne s'affiche et rien ne casse.
 *
 * Texte simple ; la partie entre crochets devient le lien vers la route donnee (sans crochets, un lien « En savoir
 * plus » est ajoute). Une astuce n'est montree qu'a qui a sa permission et quand sa condition est vraie (une astuce
 * deja suivie, comme la double authentification activee, disparait) ; une condition qui plante masque l'astuce.
 */
class PluginTips
{
    /** Accueil des comptes connectes (eleves et personnel) */
    public const HOME = 'home';
    /** Tableau de bord de l'administration (personnel) */
    public const ADMIN = 'admin';
    public const PLACES = [self::HOME, self::ADMIN];
    public const TEXT_MAX = 300;

    /** @var array<string, array{plugin: string, place: string, text: string, route: ?string, permission: ?string, when: ?\Closure}> */
    private array $tips = [];

    /**
     * @param  ?string  $permission  cle de App\Support\Permission, d'une extension (`id.cle`), Manifest::ADMIN_ONLY ou null
     * @param  ?\Closure(User): bool  $when  condition d'affichage
     */
    public function add(string $pluginId, string $key, string $place, string $text, ?string $route, ?string $permission, ?\Closure $when): void
    {
        $this->tips["{$pluginId}.{$key}"] = ['plugin' => $pluginId, 'place' => $place, 'text' => $text, 'route' => $route,
            'permission' => $permission, 'when' => $when];
    }

    /** @return list<array{id: string, plugin: string, place: string, text: string}> toutes les astuces declarees (page de reglage) */
    public function all(): array
    {
        return array_map(fn (string $id, array $tip) => ['id' => $id, 'plugin' => $tip['plugin'], 'place' => $tip['place'], 'text' => $tip['text']],
            array_keys($this->tips), $this->tips);
    }

    /** @return list<array{id: string, html: string}> astuces de cet endroit pour ce compte, HTML echappe pret a afficher */
    public function for(User $user, string $place): array
    {
        if ($place === self::ADMIN && ! $user->hasAdminAccess()) {
            return [];
        }
        $shown = [];
        foreach ($this->tips as $id => $tip) {
            if ($tip['place'] !== $place || ! PluginPermission::allows($user, $tip['permission'])) {
                continue;
            }
            $html = PluginGuard::run($tip['plugin'], "astuce « {$id} »", fn () => ($tip['when'] === null || ($tip['when'])($user))
                ? self::html($tip['text'], $tip['route'] === null ? null : route($tip['route'])) : null);
            if ($html !== null) {
                $shown[] = ['id' => $id, 'html' => $html];
            }
        }

        return $shown;
    }

    /** Texte echappe ; `[...]` devient le lien (le premier seulement), sinon « En savoir plus » s'ajoute a la fin. */
    public static function html(string $text, ?string $url): string
    {
        $html = e($text);
        if ($url === null) {
            return str_replace(['[', ']'], '', $html);
        }
        $link = fn (string $label) => '<a href="' . e($url) . '">' . $label . '</a>';
        $count = 0;
        $html = preg_replace_callback('/\[([^\]]+)\]/', fn (array $m) => $link($m[1]), $html, 1, $count);

        return str_replace(['[', ']'], '', $html) . ($count === 0 ? ' ' . $link('En savoir plus') : '');
    }
}
