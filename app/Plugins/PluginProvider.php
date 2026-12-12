<?php

namespace App\Plugins;

use App\Documents\DocumentData;
use App\Documents\DocumentType;
use App\Documents\DocumentTypes;
use App\Documents\PageSpec;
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
 * - API 3 : pages des comptes connectes et pages publiques (`/ext/{id}/...`) ;
 * - API 4 : e-mails et PDF personnalisables dans Admin > Modeles (document()) ;
 * - API 5 : pages personnalisables de la meme facon (page()) ;
 * - API 6 : blocs de l'accueil et du profil des comptes connectes, astuces « Le saviez-vous ? » (tip()).
 * Le code de l'extension appele par le site (ecouteur, bloc, tache) passe par PluginGuard : une erreur est inscrite dans
 * les logs et n'arrete jamais l'operation du site. Les migrations de database/migrations sont lancees par le site a
 * l'activation et a l'installation d'une mise a jour de l'extension, jamais par la mise a jour du site.
 */
abstract class PluginProvider extends ServiceProvider
{
    private const TASK_NAME = '/^[a-z][a-z0-9-]{0,39}$/';
    private const LOWER_NAME = '/^[a-z][a-z0-9_]{0,39}$/';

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
     * permission (cle declaree dans plugin.json, Manifest::ADMIN_ONLY, ou null pour tout le personnel depuis l'API 6).
     * Une vue qui ne rend rien ne laisse pas de carte.
     *
     * @param  ?callable(\App\Models\User): array  $data  variables de la vue, calculees a l'affichage
     */
    protected function dashboardWidget(string $title, string $view, ?string $permission, ?callable $data = null, string $icon = 'bi-puzzle'): void
    {
        $this->widget(PluginWidgets::DASHBOARD, $title, $view, $permission === null ? null : $this->permissionKey($permission), $data, $icon);
    }

    /**
     * Bloc de la page d'accueil des comptes connectes (API 6), dans une carte titree, pour chacun. Il s'affiche a
     * l'emplacement « Blocs des extensions » de la page (Parametres > E-mails, PDF et pages). Vue vide : pas de carte.
     *
     * @param  ?callable(\App\Models\User): array  $data  variables de la vue, calculees a l'affichage
     */
    protected function homeWidget(string $title, string $view, ?callable $data = null, string $icon = 'bi-puzzle'): void
    {
        $this->widget(PluginWidgets::HOME, $title, $view, null, $data, $icon);
    }

    /**
     * Carte de la page Mon profil (API 6), pour chacun : reglages personnels de l'extension. Son formulaire envoie
     * vers une route de userRoutes(). Vue vide : pas de carte.
     *
     * @param  ?callable(\App\Models\User): array  $data  variables de la vue, calculees a l'affichage
     */
    protected function profileWidget(string $title, string $view, ?callable $data = null, string $icon = 'bi-puzzle'): void
    {
        $this->widget(PluginWidgets::PROFILE, $title, $view, null, $data, $icon);
    }

    /**
     * Carte de la fiche d'un compte dans l'administration (API 7), pour le personnel qui gere ce compte. La fonction
     * recoit le compte affiche (le sujet de la fiche), pas le membre du personnel qui la regarde. Vue vide : pas de carte.
     *
     * @param  ?string  $permission  cle de App\Support\Permission, d'une extension (`id.cle`), Manifest::ADMIN_ONLY, ou null (tout le personnel qui ouvre la fiche)
     * @param  ?callable(\App\Models\User): array  $data  variables de la vue, calculees sur le compte affiche
     */
    protected function userPageWidget(string $title, string $view, ?string $permission = null, ?callable $data = null, string $icon = 'bi-puzzle'): void
    {
        $this->widget(PluginWidgets::USER, $title, $view, $permission === null ? null : $this->permissionKey($permission), $data, $icon);
    }

    /**
     * Astuce « Le saviez-vous ? » (API 6), montree par l'extension d'affichage des astuces si elle est installee
     * (voir App\Plugins\PluginTips). Texte simple ; la partie entre crochets devient le lien vers la route.
     *
     * @param  string  $place  PluginTips::HOME (accueil) ou PluginTips::ADMIN (tableau de bord du personnel)
     * @param  ?string  $permission  cle de App\Support\Permission, d'une extension (`id.cle`), Manifest::ADMIN_ONLY ou null
     * @param  ?\Closure(\App\Models\User): bool  $when  condition d'affichage (fausse : astuce deja suivie, sans objet)
     */
    protected function tip(string $key, string $text, string $place = PluginTips::HOME, ?string $route = null, ?string $permission = null,
        ?\Closure $when = null): void
    {
        $text = trim($text);
        if (! preg_match(self::LOWER_NAME, $key) || ! in_array($place, PluginTips::PLACES, true) || $text === ''
            || mb_strlen($text) > PluginTips::TEXT_MAX) {
            throw new \LogicException("Astuce « {$key} » invalide : nom en minuscules (a-z, 0-9, _), endroit home ou admin, texte de 1 à "
                . PluginTips::TEXT_MAX . ' caractères.');
        }
        $this->app->make(PluginTips::class)->add($this->plugin->id, $key, $place, $text, $route, $permission, $when);
    }

    /**
     * Autorise les votes sur les astuces que cette extension gere elle-meme, hors `tip()` (par exemple des astuces
     * ecrites dans l'administration). Le rappel recoit le compte et la cle du vote, et rend true ou false, ou null si
     * la cle ne concerne pas cette extension. Une erreur du rappel vaut « non » (le vote est refuse en silence).
     *
     * @param  \Closure(\App\Models\User, string): ?bool  $authorizer
     */
    protected function authorizeTipVotes(\Closure $authorizer): void
    {
        $id = $this->plugin->id;
        $this->app->make(PluginTips::class)->authorizeVotesWith(
            fn ($user, string $key) => PluginGuard::run($id, 'autorisation de vote d\'astuce', fn () => $authorizer($user, $key))
        );
    }

    /**
     * E-mail ou PDF personnalisable dans Admin > Modeles, cle `{id}.{nom}`, range sous le nom de l'extension. L'envoi
     * passe par une classe qui etend App\Mail\DocumentMail (e-mail) ou par App\Documents\DocumentPdf (PDF).
     * Une erreur dans les fonctions de l'extension donne un modele vide ou des exemples vides, jamais une erreur du site.
     *
     * @param  string  $kind  DocumentType::MAIL ou DocumentType::PDF
     * @param  array<string, array{0: string, 1: string}>  $variables  cle => [libelle, exemple]
     * @param  array|\Closure(): array  $datasets  listes et tableaux (voir DocumentType)
     * @param  \Closure(): array  $defaultDesign  modele d'origine (voir App\Documents\Design ; App\Documents\MailFrame aide pour un e-mail)
     * @param  \Closure(): DocumentData  $sample  donnees d'exemple de l'apercu
     */
    protected function document(string $name, string $kind, string $label, string $description, array $variables, array|\Closure $datasets,
        \Closure $defaultDesign, \Closure $sample): void
    {
        if (! preg_match(self::LOWER_NAME, $name) || ! in_array($kind, [DocumentType::MAIL, DocumentType::PDF], true)) {
            throw new \LogicException("Document « {$name} » ({$kind}) invalide : nom en minuscules (a-z, 0-9, _), genre mail ou pdf.");
        }
        $id = $this->plugin->id;
        $guard = fn (string $what, \Closure $code, mixed $fallback) => fn () => PluginGuard::run($id, "{$what} du document {$name}", $code, $fallback);
        $this->app->make(DocumentTypes::class)->register(new DocumentType("{$id}.{$name}", $kind, $label, $this->plugin->name(), $description, $variables,
            $guard('données', $datasets instanceof \Closure ? $datasets : fn () => $datasets, []),
            $guard('modèle d\'origine', $defaultDesign, ['blocks' => []]),
            $guard('exemples', $sample, new DocumentData())), site: false);
    }

    /**
     * Page de l'extension personnalisable dans Parametres > E-mails, PDF et pages, cle `{id}.{nom}`. Sa vue inclut
     * `@include('documents.page', ['document' => '{id}.{nom}'])` la ou le contenu doit apparaitre ; ses blocs du site
     * (widgets) sont des vues de l'extension (voir App\Documents\PageSpec). Une erreur dans les fonctions de
     * l'extension donne un modele vide ou un apercu sans donnees, jamais une erreur du site.
     *
     * @param  array<string, array>  $widgets  blocs de la page : label, icon, view, required, fields, defaults
     * @param  \Closure(): array  $defaultDesign  modele d'origine (voir App\Documents\Design)
     * @param  array<string, array{0: string, 1: string}>  $variables  cle => [libelle, exemple]
     * @param  ?\Closure(): array  $preview  variables de la vue pour l'apercu de l'editeur
     * @param  ?\Closure(array): array  $values  valeurs des variables, d'apres les variables de la vue
     */
    protected function page(string $name, string $label, string $description, string $view, array $widgets, \Closure $defaultDesign,
        array $variables = [], ?\Closure $preview = null, ?\Closure $values = null): void
    {
        if (! preg_match(self::LOWER_NAME, $name)) {
            throw new \LogicException("Page « {$name} » invalide : nom en minuscules (a-z, 0-9, _).");
        }
        $id = $this->plugin->id;
        $guard = fn (string $what, \Closure $code, mixed $fallback) => fn (...$arguments) => PluginGuard::run($id, "{$what} de la page {$name}", fn () => $code(...$arguments), $fallback);
        $sample = fn () => new DocumentData(array_map(fn ($variable) => $variable[1] ?? '', $variables));
        $this->app->make(DocumentTypes::class)->register(new DocumentType("{$id}.{$name}", DocumentType::PAGE, $label, $this->plugin->name(), $description,
            $variables, [], $guard('modèle d\'origine', $defaultDesign, ['blocks' => []]), $sample,
            new PageSpec($view, $widgets, $guard('aperçu', $preview ?? fn () => [], []), $values === null ? null : $guard('variables', $values, []))), site: false);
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

    private function widget(string $place, string $title, string $view, ?string $permission, ?callable $data, string $icon): void
    {
        if (! preg_match('/^bi-[a-z0-9-]+$/', $icon)) {
            throw new \LogicException("Icône « {$icon} » invalide (bi-...).");
        }
        $this->app->make(PluginWidgets::class)->add($this->plugin->id, $place, $title, $icon, $view, $permission, $data);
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
