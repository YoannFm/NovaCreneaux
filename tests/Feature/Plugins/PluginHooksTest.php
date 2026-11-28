<?php

namespace Tests\Feature\Plugins;

use App\Events\ReservationCreated;
use App\Models\ActivityLog;
use App\Models\Resource;
use App\Models\Webhook;
use App\Models\WebhookDelivery;
use App\Plugins\Manifest;
use App\Plugins\PluginManager;
use App\Plugins\PluginProvider;
use App\Plugins\PluginSettings;
use App\Services\ReservationService;
use App\Support\Permission;
use App\Support\WebhookEvent;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use NovaPlugin\Hooks\HooksProvider;
use Tests\Support\BuildsPlugins;
use Tests\Support\CreatesStaff;
use Tests\TestCase;

/** Points d'accroche de l'API 2 des extensions : evenements, blocs du tableau de bord, reglages, taches planifiees. */
class PluginHooksTest extends TestCase
{
    use BuildsPlugins, CreatesStaff, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPlugins();
        config(['nova.version' => '1.7.0']);
    }

    protected function tearDown(): void
    {
        $this->tearDownPlugins();
        parent::tearDown();
    }

    private function activate(): PluginManager
    {
        $this->installFixture('hooks', fixture: 'hooks');
        $this->app->make(PluginManager::class)->enable('hooks');

        return $this->reloadPlugins();
    }

    private function hooks(): \App\Plugins\Plugin
    {
        return $this->app->make(PluginManager::class)->loaded('hooks');
    }

    private function fixtureManifest(): array
    {
        return json_decode(file_get_contents(base_path('tests/Fixtures/plugins/hooks/plugin.json')), true);
    }

    /** Fournisseur ajoute a l'extension active, pour essayer un comportement precis (erreur...). */
    private function registerProvider(callable $boot): void
    {
        $provider = new class($this->app) extends PluginProvider {
            public $onBoot;

            public function boot(): void
            {
                ($this->onBoot)($this);
            }

            public function __call($method, $arguments)
            {
                return $this->{$method}(...$arguments);
            }
        };
        $provider->onBoot = $boot;
        $provider->bindPlugin($this->hooks());
        // Les classes anonymes de cette methode portent toutes le meme nom : sans force, Laravel ignorerait la deuxieme
        $this->app->register($provider, force: true);
    }

    private function book(): void
    {
        $slot = Resource::create(['name' => 'CDI', 'is_active' => true, 'open_time' => '00:00', 'close_time' => '23:59', 'closed_days' => []])
            ->slots()->create(['name' => 'Soir', 'start_time' => '23:00', 'end_time' => '23:30', 'max_capacity' => 5, 'is_active' => true]);
        $result = app(ReservationService::class)->createByStaff($this->student(), $slot->id, today()->toDateString());
        $this->assertTrue($result['ok'], json_encode($result));
    }

    public function test_settings_are_validated_in_the_manifest_and_require_api_2(): void
    {
        $this->assertSame([], Manifest::parse(json_encode($this->fixtureManifest()))['problems']);
        $settings = Manifest::parse(json_encode($this->fixtureManifest()))['manifest']['settings'];
        $this->assertSame('reservations', $settings['unite']['default'], 'premier choix par defaut');

        $bad = [
            'api 1' => ['api' => 1],
            'type inconnu' => ['settings' => ['x' => ['label' => 'X', 'type' => 'color']]],
            'cle invalide' => ['settings' => ['X Y' => ['label' => 'X', 'type' => 'text']]],
            'sans libelle' => ['settings' => ['x' => ['type' => 'text']]],
            'defaut du mauvais type' => ['settings' => ['x' => ['label' => 'X', 'type' => 'boolean', 'default' => 'oui']]],
            'nombre hors bornes' => ['settings' => ['x' => ['label' => 'X', 'type' => 'number', 'default' => 9, 'min' => 1, 'max' => 5]]],
            'choix sans options' => ['settings' => ['x' => ['label' => 'X', 'type' => 'select', 'options' => []]]],
            'defaut hors des choix' => ['settings' => ['x' => ['label' => 'X', 'type' => 'select', 'options' => ['a' => 'A'], 'default' => 'b']]],
            'liste' => ['settings' => [['label' => 'X', 'type' => 'text']]],
        ];
        foreach ($bad as $case => $change) {
            $this->assertNull(Manifest::parse(json_encode($change + $this->fixtureManifest()))['manifest'], $case);
        }
    }

    public function test_an_api_1_plugin_still_loads(): void
    {
        $this->installFixture();
        $this->app->make(PluginManager::class)->enable('hello');

        $this->assertNotNull($this->reloadPlugins()->loaded('hello'));
    }

    public function test_a_plugin_listens_to_site_events_and_reads_its_settings(): void
    {
        $this->activate();
        $this->book();
        $this->assertSame(1, (int) Cache::get(HooksProvider::COUNTER));

        app(PluginSettings::class)->save($this->hooks(), ['compter' => false] + app(PluginSettings::class)->values($this->hooks()));
        $this->book();
        $this->assertSame(1, (int) Cache::get(HooksProvider::COUNTER), 'reglage desactive');
    }

    public function test_a_failing_listener_never_stops_the_reservation_nor_the_webhooks(): void
    {
        $this->activate();
        Webhook::create(['name' => 'Test', 'url' => 'https://exemple.fr/hook', 'events' => [WebhookEvent::RESERVATION_CREATED], 'is_active' => true, 'secret' => 'x']);
        Log::spy();
        $this->registerProvider(fn ($provider) => $provider->listen(ReservationCreated::class, fn () => throw new \RuntimeException('panne')));

        $this->book();

        $this->assertSame(1, WebhookDelivery::where('event', WebhookEvent::RESERVATION_CREATED)->count());
        $this->assertSame(1, (int) Cache::get(HooksProvider::COUNTER), "l'autre ecouteur a tourne");
        Log::shouldHaveReceived('error')->withArgs(fn ($message) => str_contains($message, 'Extension « hooks »') && str_contains($message, 'panne'));
    }

    public function test_only_site_events_can_be_listened_to(): void
    {
        $this->activate();

        $this->expectException(\LogicException::class);
        $this->registerProvider(fn ($provider) => $provider->listen(\Illuminate\Auth\Events\Login::class, fn () => null));
    }

    public function test_the_dashboard_widget_is_shown_only_with_its_permission(): void
    {
        $this->activate();
        Cache::put(HooksProvider::COUNTER, 3);

        $this->actingAs($this->admin())->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Exemple')->assertSee('Réservations comptées : <strong>3</strong> / 10', false);
        $this->actingAs($this->staff(['hooks.voir'], 'avec'))->get(route('admin.dashboard'))->assertOk()->assertSee('Réservations comptées');
        $this->actingAs($this->staff([Permission::RESOURCES], 'sans'))->get(route('admin.dashboard'))->assertOk()->assertDontSee('Réservations comptées');
    }

    public function test_a_failing_widget_is_left_out_and_the_dashboard_still_opens(): void
    {
        $this->activate();
        $this->registerProvider(fn ($provider) => $provider->dashboardWidget('En panne', 'hooks::absente', 'voir'));

        $this->actingAs($this->admin())->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Réservations comptées')->assertDontSee('En panne');
    }

    public function test_settings_are_edited_validated_and_logged_by_administrators_only(): void
    {
        $this->activate();
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.plugins.index'))->assertSee(route('admin.plugins.settings', 'hooks'));
        $this->get(route('admin.plugins.settings', 'hooks'))->assertOk()
            ->assertSee('Titre du bloc')->assertSee('Nombre de réservations visé.')->assertSee('name="settings[compter]" value="0"', false);

        $this->from(route('admin.plugins.settings', 'hooks'))->put(route('admin.plugins.settings.update', 'hooks'), ['settings' => [
            'titre' => 'Passages', 'objectif' => 999, 'compter' => '1', 'unite' => 'inconnue',
        ]])->assertSessionHasErrors(['settings.objectif', 'settings.unite']);

        $this->put(route('admin.plugins.settings.update', 'hooks'), ['settings' => [
            'titre' => 'Passages', 'objectif' => '25', 'compter' => '0', 'unite' => 'places',
        ]])->assertRedirect(route('admin.plugins.settings', 'hooks'));

        $settings = app(PluginSettings::class);
        $this->assertSame(['titre' => 'Passages', 'objectif' => 25, 'compter' => false, 'unite' => 'places'], $settings->values($this->hooks()));
        $log = ActivityLog::where('action', "Réglages d'extension modifiés")->sole();
        // assertEquals : MySQL 8 range a sa facon les cles d'une colonne JSON
        $this->assertEquals(['old' => 10, 'new' => 25], $log->changes['objectif']);

        $this->put(route('admin.plugins.settings.update', 'hooks'), ['settings' => ['titre' => '', 'objectif' => '25', 'compter' => '0', 'unite' => 'places']]);
        $this->assertSame('Réservations comptées', $settings->get('hooks', 'titre'), 'texte vide = valeur par defaut');

        $this->actingAs($this->staff(['hooks.voir']))->get(route('admin.plugins.settings', 'hooks'))->assertRedirect(route('admin.dashboard'));
    }

    public function test_settings_of_an_inactive_plugin_are_not_editable(): void
    {
        $this->installFixture('hooks', fixture: 'hooks');

        $this->actingAs($this->admin())->get(route('admin.plugins.settings', 'hooks'))
            ->assertRedirect(route('admin.plugins.index'))->assertSessionHas('error');
        $this->put(route('admin.plugins.settings.update', 'hooks'), ['settings' => ['titre' => 'x']])->assertRedirect(route('admin.plugins.index'));
        $this->assertSame(0, \App\Models\Setting::where('key', 'like', 'plugin.%')->count());
    }

    public function test_scheduled_tasks_are_registered_and_guarded(): void
    {
        $this->activate();
        $this->registerProvider(fn ($provider) => $provider->hourly('panne', fn () => throw new \RuntimeException('tache en panne')));

        $events = collect(app(Schedule::class)->events())->keyBy(fn ($event) => $event->description);
        $this->assertSame('30 6 * * *', $events['plugin:hooks:bilan']->expression);
        $this->assertSame('0 * * * *', $events['plugin:hooks:panne']->expression);

        $events['plugin:hooks:bilan']->run($this->app);
        $this->assertNotNull(Cache::get(HooksProvider::LAST_RUN));

        Log::spy();
        $events['plugin:hooks:panne']->run($this->app);
        Log::shouldHaveReceived('error')->withArgs(fn ($message) => str_contains($message, 'tâche « panne »'));
    }

    public function test_hooks_check_their_arguments(): void
    {
        $this->activate();
        $invalid = [
            'permission non declaree' => fn ($p) => $p->dashboardWidget('X', 'hooks::widget', 'inconnue'),
            'icone' => fn ($p) => $p->dashboardWidget('X', 'hooks::widget', 'voir', icon: 'javascript'),
            'nom de tache' => fn ($p) => $p->daily('Mon Bilan', fn () => null),
            'heure' => fn ($p) => $p->daily('bilan2', fn () => null, '25:00'),
            'reglage inconnu' => fn ($p) => $p->setting('inconnu'),
        ];
        foreach ($invalid as $case => $boot) {
            try {
                $this->registerProvider($boot);
                $this->fail("{$case} : exception attendue");
            } catch (\LogicException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}
