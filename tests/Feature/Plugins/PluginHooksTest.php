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

/**
 * Points d'accroche des API 2 a 6 des extensions : evenements, blocs du tableau de bord, reglages, taches planifiees,
 * e-mails facultatifs, pages des comptes, pages publiques et menu du compte, documents et pages, blocs de l'accueil et
 * du profil, astuces.
 */
class PluginHooksTest extends TestCase
{
    use BuildsPlugins, CreatesStaff, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPlugins();
        config(['nova.version' => '1.10.0']);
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

    /** Reservation de demain : une seance d'aujourd'hui serait deja terminee si la suite tourne apres 23 h 30. */
    private function book(?\App\Models\User $user = null): void
    {
        $slot = Resource::create(['name' => 'CDI', 'is_active' => true, 'open_time' => '00:00', 'close_time' => '23:59', 'closed_days' => []])
            ->slots()->create(['name' => 'Soir', 'start_time' => '23:00', 'end_time' => '23:30', 'max_capacity' => 5, 'is_active' => true]);
        $result = app(ReservationService::class)->createByStaff($user ?? $this->student(), $slot->id, today()->addDay()->toDateString());
        $this->assertTrue($result['ok'], json_encode($result));
    }

    public function test_settings_are_validated_in_the_manifest_and_require_api_2(): void
    {
        $this->assertSame([], Manifest::parse(json_encode($this->fixtureManifest()))['problems']);
        $settings = Manifest::parse(json_encode($this->fixtureManifest()))['manifest']['settings'];
        $this->assertSame('reservations', $settings['unite']['default'], 'premier choix par defaut');

        $bad = [
            'api 1' => ['api' => 1],
            'e-mails en api 2' => ['api' => 2, 'settings' => []],
            'e-mail sans libelle' => ['mails' => ['x' => ['help' => 'y']]],
            'cle d e-mail invalide' => ['mails' => ['Mon Mail' => ['label' => 'X']]],
            'menu du compte vers une autre extension' => ['account_menu' => [['label' => 'X', 'icon' => 'bi-x', 'route' => 'plugin.autre.index']]],
            'menu du compte vers l administration' => ['account_menu' => [['label' => 'X', 'icon' => 'bi-x', 'route' => 'admin.plugin.hooks.index']]],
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
            ->assertSee('Exemple')->assertSee('Réservations comptées : <strong>3</strong> / 10', false)
            // Au-dessus des dernieres reservations, longue liste qui les repoussait en bas de page
            ->assertSeeInOrder(['Réservations comptées', 'Dernières réservations']);
        $this->actingAs($this->staff(['hooks.voir'], 'avec'))->get(route('admin.dashboard'))->assertOk()->assertSee('Réservations comptées');
        $this->actingAs($this->staff([Permission::RESOURCES], 'sans'))->get(route('admin.dashboard'))->assertOk()->assertDontSee('Réservations comptées');

        // API 6 : sans permission, le bloc est pour tout le personnel
        $this->registerProvider(fn ($provider) => $provider->dashboardWidget('Pour tous', 'hooks::profile', null));
        $this->actingAs($this->staff([Permission::RESOURCES], 'sans'))->get(route('admin.dashboard'))->assertOk()->assertSee('Pour tous');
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
            'nom de document' => fn ($p) => $p->document('Mon Document', 'mail', 'X', 'X', [], [], fn () => [], fn () => new \App\Documents\DocumentData()),
            'nom d astuce' => fn ($p) => $p->tip('Mon Astuce', 'Texte'),
            'endroit d astuce' => fn ($p) => $p->tip('astuce', 'Texte', 'ailleurs'),
            'texte d astuce vide' => fn ($p) => $p->tip('astuce', '  '),
            'texte d astuce trop long' => fn ($p) => $p->tip('astuce', str_repeat('a', 301)),
            'icone de l accueil' => fn ($p) => $p->homeWidget('X', 'hooks::home', icon: 'rouge'),
            'genre de document' => fn ($p) => $p->document('doc', 'word', 'X', 'X', [], [], fn () => [], fn () => new \App\Documents\DocumentData()),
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

    public function test_a_plugin_mail_follows_its_declared_default_until_the_administrator_changes_it(): void
    {
        $this->installFixture('hooks', fixture: 'hooks', edit: fn (array $m) => ['mails' => ['resume' => ['label' => 'Résumé', 'default' => false]]] + $m);
        $this->app->make(PluginManager::class)->enable('hooks');
        $this->reloadPlugins();
        $student = $this->student();

        $this->assertFalse($student->wantsMail('hooks.resume'));
        $this->actingAs($this->admin())->get(route('admin.settings.mail'))->assertSee('Résumé');
        $this->post(route('admin.settings.mail.update'), ['mail_driver' => 'disabled', 'mail_defaults' => ['hooks.resume' => '1']]);
        $this->assertTrue($student->fresh()->wantsMail('hooks.resume'));
    }

    public function test_a_plugin_mail_reserved_to_a_permission_is_only_offered_to_accounts_that_have_it(): void
    {
        $this->installFixture('hooks', fixture: 'hooks', edit: fn (array $m) => ['mails' => ['resume' => ['label' => 'Résumé du personnel', 'permission' => 'voir']]] + $m);
        $this->app->make(PluginManager::class)->enable('hooks');
        $this->reloadPlugins();
        $student = $this->student();
        $student->forceFill(['mail_choices' => ['hooks.resume' => false]])->save();

        $this->actingAs($student)->get(route('profile.edit'))->assertDontSee('Résumé du personnel');
        $this->patch(route('profile.mails'), ['mails' => ['reservation_confirmed', 'hooks.resume']])->assertSessionHasErrors('mails.1');
        $this->patch(route('profile.mails'), ['mails' => ['reservation_confirmed']])->assertSessionHasNoErrors();
        $this->assertFalse($student->fresh()->mail_choices['hooks.resume'], 'choix d un e-mail non propose garde tel quel');

        $this->actingAs($this->staff(['hooks.voir'], 'equipe'))->get(route('profile.edit'))->assertSee('Résumé du personnel');
        $this->actingAs($this->admin())->get(route('admin.settings.mail'))->assertSee('Résumé du personnel')
            ->assertSee('Seulement pour les comptes qui ont la permission « Voir le bloc d&#039;exemple ».', false);
        $this->assertNull(Manifest::parse(json_encode(['mails' => ['x' => ['label' => 'X', 'permission' => 'inconnue']]] + json_decode(file_get_contents(base_path('tests/Fixtures/plugins/hooks/plugin.json')), true)))['manifest']);
    }

    public function test_plugin_mails_can_be_refused_in_the_profile_and_stay_refused_while_disabled(): void
    {
        $this->activate();
        $student = $this->student();

        $this->actingAs($student)->get(route('profile.edit'))->assertOk()
            ->assertSee('Résumé de mes réservations')->assertSee('value="hooks.resume"', false);
        $this->patch(route('profile.mails'), ['mails' => ['reservation_confirmed', 'cancelled_by_me', 'cancelled_by_admin', 'slot_changed']])
            ->assertRedirect(route('profile.edit'));
        $this->assertFalse($student->fresh()->wantsMail('hooks.resume'));
        $this->assertTrue($student->fresh()->wantsMail('reservation_confirmed'));

        $this->app->make(PluginManager::class)->disable('hooks');
        $this->reloadPlugins();
        $this->get(route('profile.edit'))->assertDontSee('Résumé de mes réservations');
        $this->patch(route('profile.mails'), ['mails' => ['reservation_confirmed']]);
        $this->assertFalse($student->fresh()->mail_choices['hooks.resume'], 'le refus est garde pendant que l extension est desactivee');
        $this->patch(route('profile.mails'), ['mails' => ['hooks.resume']])->assertSessionHasErrors('mails.0');
    }

    public function test_account_pages_need_a_signed_in_account_and_appear_in_the_account_menu(): void
    {
        $this->activate();

        $this->get(route('plugin.hooks.mine'))->assertRedirect(route('login'));
        $this->assertSame(url('/ext/hooks'), route('plugin.hooks.mine'));
        $this->actingAs($this->student())->get(route('plugin.hooks.mine'))->assertOk()->assertSee('Vous avez 0 réservation(s).')
            ->assertSee('Mes passages')->assertSee('bi-person-walking', false);
    }

    public function test_public_pages_are_open_and_rate_limited(): void
    {
        $this->activate();

        $this->getJson(route('plugin.hooks.state'))->assertOk()->assertJson(['ok' => true]);
        for ($i = 1; $i < 120; $i++) {
            $this->getJson(route('plugin.hooks.state'));
        }
        $this->getJson(route('plugin.hooks.state'))->assertStatus(429);
    }

    public function test_a_plugin_declares_its_own_email_and_pdf_templates(): void
    {
        $this->activate();
        $types = app(\App\Documents\DocumentTypes::class);
        $this->assertSame("Exemple de l'API 7", $types->find('hooks.resume')->group);

        $this->actingAs($this->admin())->get(route('admin.documents.index'))->assertSee('Résumé de mes réservations')->assertSee('Liste des passages');
        $this->get(route('admin.documents.edit', 'hooks.passages'))->assertOk();

        (new \NovaPlugin\Hooks\SummaryMail('<Salle 1>'))->assertSeeInHtml('Vous avez réservé : &lt;Salle 1&gt;.', false)->assertSeeInHtml('merci de ne pas y répondre');
        $design = $types->find('hooks.resume')->defaultDesign();
        $design['subject'] = 'Nouveau résumé';
        app(\App\Documents\DocumentDesigns::class)->save($types->find('hooks.resume'), $design);
        $this->assertSame('Nouveau résumé', (new \NovaPlugin\Hooks\SummaryMail('CDI'))->envelope()->subject);

        $pdf = app(\App\Documents\DocumentPdf::class)->render('hooks.passages', new \App\Documents\DocumentData([], ['passages' => \App\Documents\DocumentData::table([['nom' => 'Noah', 'heure' => '11:00']])]));
        $this->assertStringStartsWith('%PDF-', $pdf);
    }

    public function test_a_failing_template_of_a_plugin_never_breaks_the_editor(): void
    {
        $this->activate();
        Log::spy();
        $this->registerProvider(fn ($provider) => $provider->document('panne', 'mail', 'En panne', 'X', [], [], fn () => throw new \RuntimeException('modèle cassé'),
            fn () => throw new \RuntimeException('exemples cassés')));

        $this->actingAs($this->admin())->get(route('admin.documents.edit', 'hooks.panne'))->assertOk();
        $this->assertSame([], app(\App\Documents\DocumentTypes::class)->find('hooks.panne')->defaultDesign()['blocks']);
        Log::shouldHaveReceived('error')->withArgs(fn ($message) => str_contains($message, 'Extension « hooks »') && str_contains($message, 'modèle cassé'));
    }

    public function test_a_plugin_declares_a_customizable_page(): void
    {
        $this->activate();
        $type = app(\App\Documents\DocumentTypes::class)->find('hooks.mes_passages');
        $design = $type->defaultDesign();
        $design['blocks'][0]['props']['html'] = 'Mes passages au CDI';
        app(\App\Documents\DocumentDesigns::class)->save($type, $design);

        $this->actingAs($this->student())->get(route('plugin.hooks.mine'))->assertOk()
            ->assertSee('Mes passages au CDI')->assertSee('Vous avez 0 réservation(s).');
        $html = $this->actingAs($this->admin())->postJson(route('admin.documents.preview', 'hooks.mes_passages'), ['design' => json_encode($design)])->json('html');
        $this->assertStringContainsString('Vous avez 3 réservation(s).', $html, 'apercu avec les donnees d exemple de l extension');
    }

    public function test_home_and_profile_widgets_are_shown_to_every_account_and_skipped_when_empty(): void
    {
        $this->activate();
        $student = $this->student();

        $this->actingAs($student)->get(route('home'))->assertOk()->assertDontSee('Passages comptés');
        $this->book($student);
        $this->actingAs($student)->get(route('home'))->assertOk()->assertSee('Passages comptés')->assertSee('Vous êtes passé 1 fois.');
        $this->actingAs($student)->get(route('profile.edit'))->assertOk()->assertSee("Réglages de l'exemple.", false);
    }

    public function test_a_user_page_widget_is_shown_on_the_fiche_with_its_permission_and_computed_on_the_subject(): void
    {
        $this->activate();
        $student = $this->student();
        $this->book($student); // le compte affiche a 1 reservation ; l'administrateur et le personnel en ont 0

        // Administrateur : la carte, calculee sur le compte affiche (le sujet), pas sur le lecteur
        $this->actingAs($this->admin())->get(route('admin.users.edit', $student))->assertOk()
            ->assertSee('Passages du compte')->assertSee('Ce compte a 1 réservation(s).');

        // Personnel qui gere les comptes et a la permission du plugin : la carte
        $this->actingAs($this->staff([Permission::USERS, 'hooks.voir']))->get(route('admin.users.edit', $student))->assertOk()
            ->assertSee('Ce compte a 1 réservation(s).');

        // Personnel qui ouvre la fiche mais n'a pas la permission du plugin : pas de carte
        $this->actingAs($this->staff([Permission::USERS], 'sans'))->get(route('admin.users.edit', $student))->assertOk()
            ->assertDontSee('Passages du compte');
    }

    public function test_plugin_widgets_stay_on_a_home_page_customized_before_they_existed(): void
    {
        $this->activate();
        $student = $this->student();
        $this->book($student);
        $type = app(\App\Documents\DocumentTypes::class)->find('page.home');
        $design = $type->defaultDesign();
        $design['blocks'] = array_values(array_filter($design['blocks'], fn ($block) => ($block['props']['widget'] ?? null) !== 'plugins'));
        app(\App\Documents\DocumentDesigns::class)->save($type, $design);

        $this->actingAs($student)->get(route('home'))->assertOk()->assertSee('Vous êtes passé 1 fois.');
    }

    public function test_tips_follow_their_place_permission_and_condition(): void
    {
        $this->activate();
        $tips = app(\App\Plugins\PluginTips::class);
        $student = $this->student();

        $this->assertSame([], $tips->for($student, \App\Plugins\PluginTips::HOME), 'condition fausse : aucune reservation');
        $this->assertSame(['hooks.passages'], array_column($tips->for($student, \App\Plugins\PluginTips::HOME, ['hooks.passages']), 'id'), 'condition ignoree');
        $this->assertSame([], $tips->for($this->staff([Permission::RESOURCES], 'sans'), \App\Plugins\PluginTips::ADMIN, ['hooks.bloc']), 'la permission compte toujours');
        $this->book($student);
        $this->assertSame([['id' => 'hooks.passages', 'html' => 'Retrouvez <a href="' . route('plugin.hooks.mine') . '">vos passages</a> à tout moment.']],
            $tips->for($student, \App\Plugins\PluginTips::HOME));
        $this->assertSame([], $tips->for($student, \App\Plugins\PluginTips::ADMIN), 'un eleve n a pas les astuces du personnel');
        $this->assertSame([], $tips->for($this->staff([Permission::RESOURCES], 'sans'), \App\Plugins\PluginTips::ADMIN));
        $this->assertSame(['hooks.bloc'], array_column($tips->for($this->staff(['hooks.voir'], 'avec'), \App\Plugins\PluginTips::ADMIN), 'id'));
        $this->assertSame([['id' => 'hooks.passages', 'plugin' => 'hooks', 'place' => 'home', 'text' => 'Retrouvez [vos passages] à tout moment.', 'conditional' => true],
            ['id' => 'hooks.bloc', 'plugin' => 'hooks', 'place' => 'admin', 'text' => 'Le bloc « Exemple » du tableau de bord compte les réservations.', 'conditional' => false]], $tips->all());
    }

    public function test_a_failing_tip_is_left_out(): void
    {
        $this->activate();
        $this->registerProvider(fn ($provider) => $provider->tip('panne', 'En panne', when: fn () => throw new \RuntimeException('panne')));
        $this->registerProvider(fn ($provider) => $provider->tip('route', 'Route [absente]', route: 'plugin.hooks.absente'));

        $this->assertSame([], app(\App\Plugins\PluginTips::class)->for($this->student(), \App\Plugins\PluginTips::HOME));
    }

    public function test_tip_text_is_escaped_and_gets_a_link(): void
    {
        $this->assertSame('a &lt;b&gt; <a href="https://exemple.fr/x?a=1&amp;b=2">lien</a> c', \App\Plugins\PluginTips::html('a <b> [lien] c', 'https://exemple.fr/x?a=1&b=2'));
        $this->assertSame('texte <a href="/x">En savoir plus</a>', \App\Plugins\PluginTips::html('texte', '/x'));
        $this->assertSame('sans lien', \App\Plugins\PluginTips::html('sans [lien]', null));
    }
}
