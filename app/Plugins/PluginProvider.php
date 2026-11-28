<?php

namespace App\Plugins;

use App\Events\SiteEvent;
use Illuminate\Console\Scheduling\CallbackEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Classe de base du fournisseur de services d'une extension. Fournit ce dont une extension a besoin et rien de plus :
 * - API 1 : vues, routes d'administration protegees par une de ses permissions ;
 * - API 2 : ecoute des evenements du site, blocs du tableau de bord, taches planifiees, lecture de ses reglages ;
 * - API 3 : pages des comptes connectes et pages publiques (`/ext/{id}/...`).
 * Le code de l'extension appele par le site (ecouteur, bloc, tache) passe par PluginGuard : une erreur est inscrite dans
 * les logs et n'arrete jamais l'operation du site. Les migrations de database/migrations sont lancees par le site a
 * l'activation et a l'installation d'une mise a jour de l'extension, jamais par la mise a jour du site.
 */
abstract class PluginProvider extends ServiceProvider
{
    private const TASK_NAME = '/^[a-z][a-z0-9-]{0,39}$/';

    protected Plugin $plugin;

    public function bindPlugin(Plugin $plugin): void
    {
        $this->plugin = $plugin;
    }

    /** Vues de resources/views, utilisables avec le prefixe de l'extension : `view('stats::index')`. */
    protected function loadViews(): void
    {
        $this->loadViewsFrom($this->plugin->path . '/resources/views', $this->plugin->id);
    }

    /**
     * Routes d'administration : `/admin/p/{id}/...`, noms `admin.plugin.{id}....`, reservees au personnel qui a la
     * permission donnee (cle declaree dans plugin.json) ou, avec `Manifest::ADMIN_ONLY`, aux administrateurs.
     */
    protected function adminRoutes(string $file, string $permission): void
    {
        $permission = $this->permissionKey($permission);

        Route::middleware(['web', 'auth', 'staff', $permission === Manifest::ADMIN_ONLY ? 'admin' : "permission:{$permission}"])
            ->prefix("admin/p/{$this->plugin->id}")
            ->name("admin.plugin.{$this->plugin->id}.")
            ->group($this->plugin->path . '/' . $file);
    }

    /**
     * Pages de tout compte connecte et actif (eleves compris) : `/ext/{id}/...`, noms `plugin.{id}....`. Chaque page
     * verifie elle-meme ce que le compte a le droit de voir (ses propres reservations seulement, par exemple).
     */
    protected function userRoutes(string $file): void
    {
        $this->routes($file, ['web', 'auth']);
    }

    /**
     * Pages ouvertes sans connexion (ecran d'affichage, flux d'agenda...) : `/ext/{id}/...`, noms `plugin.{id}....`,
     * 120 requetes par minute et par visiteur. Rien de personnel sans un jeton secret dans l'adresse.
     */
    protected function publicRoutes(string $file): void
    {
        $this->routes($file, ['web', "throttle:120,1,plugin-{$this->plugin->id}"]);
    }

    /**
     * Ecoute un evenement du site (une classe de App\Events qui implemente SiteEvent). L'ecouteur s'execute pendant
     * la requete : il doit etre rapide (un travail long va dans une tache planifiee).
     *
     * @param  class-string<SiteEvent>  $event
     * @param  callable(SiteEvent): mixed  $listener
     */
    protected function listen(string $event, callable $listener): void
    {
        if (! is_subclass_of($event, SiteEvent::class)) {
            throw new \LogicException("{$event} n'est pas un événement du site (" . SiteEvent::class . ').');
        }
        $id = $this->plugin->id;
        // Ne rien renvoyer : un ecouteur qui renvoie false arrete les ecouteurs suivants (webhooks, autres extensions)
        Event::listen($event, function (SiteEvent $fired) use ($id, $event, $listener): void {
            PluginGuard::run($id, 'écoute de ' . class_basename($event), fn () => $listener($fired));
        });
    }

    /**
     * Bloc du tableau de bord de l'administration : la vue est affichee dans une carte titree, seulement pour qui a la
     * permission (cle declaree dans plugin.json, ou Manifest::ADMIN_ONLY).
     *
     * @param  ?callable(\App\Models\User): array  $data  variables de la vue, calculees a l'affichage
     */
    protected function dashboardWidget(string $title, string $view, string $permission, ?callable $data = null, string $icon = 'bi-puzzle'): void
    {
        if (! preg_match('/^bi-[a-z0-9-]+$/', $icon)) {
            throw new \LogicException("Icône « {$icon} » invalide (bi-...).");
        }
        $this->app->make(PluginWidgets::class)->add($this->plugin->id, $title, $icon, $view, $this->permissionKey($permission), $data);
    }

    /** Tache lancee chaque jour a l'heure donnee (HH:MM, fuseau du site) par le planificateur (cron du serveur). */
    protected function daily(string $name, callable $task, string $time = '03:00'): void
    {
        if (! preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $time)) {
            throw new \LogicException("Heure « {$time} » invalide (HH:MM).");
        }
        $this->schedule($name, $task, fn (CallbackEvent $event) => $event->dailyAt($time));
    }

    /** Tache lancee chaque heure par le planificateur (cron du serveur). */
    protected function hourly(string $name, callable $task): void
    {
        $this->schedule($name, $task, fn (CallbackEvent $event) => $event->hourly());
    }

    /** Valeur d'un reglage declare dans plugin.json (`settings`), du type declare. */
    protected function setting(string $key): mixed
    {
        return $this->app->make(PluginSettings::class)->get($this->plugin->id, $key);
    }

    /** @param  list<string>  $middleware */
    private function routes(string $file, array $middleware): void
    {
        Route::middleware($middleware)
            ->prefix("ext/{$this->plugin->id}")
            ->name("plugin.{$this->plugin->id}.")
            ->group($this->plugin->path . '/' . $file);
    }

    /** @param  callable(CallbackEvent): mixed  $frequency */
    private function schedule(string $name, callable $task, callable $frequency): void
    {
        if (! preg_match(self::TASK_NAME, $name)) {
            throw new \LogicException("Nom de tâche « {$name} » invalide (minuscules, chiffres et tirets).");
        }
        $id = $this->plugin->id;
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule) use ($id, $name, $task, $frequency) {
            $event = $schedule->call(function () use ($id, $name, $task): void {
                PluginGuard::run($id, "tâche « {$name} »", $task);
            })->name("plugin:{$id}:{$name}")->withoutOverlapping();
            $frequency($event);
        });
    }

    /** Cle complete d'une permission declaree dans plugin.json (`id.cle`), ou Manifest::ADMIN_ONLY. */
    private function permissionKey(string $permission): string
    {
        if ($permission === Manifest::ADMIN_ONLY) {
            return $permission;
        }
        if (! array_key_exists($permission, $this->plugin->permissions())) {
            throw new \LogicException("Permission « {$permission} » non déclarée dans plugin.json.");
        }

        return "{$this->plugin->id}.{$permission}";
    }
}
