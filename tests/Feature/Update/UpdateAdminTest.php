<?php

namespace Tests\Feature\Update;

use App\Models\Role;
use App\Models\User;
use App\Services\Update\UpdateManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Support\Facades\Http;
use Illuminate\Console\Scheduling\Schedule;
use Tests\Support\BuildsReleases;
use Tests\Support\CreatesStaff;
use Tests\TestCase;

class UpdateAdminTest extends TestCase
{
    use BuildsReleases, CreatesStaff, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpRelease();
        Cache::forget('update_check');
        Cache::forget('update_latest');
        // Toute l'application utilise le site factice (dossiers temporaires), jamais le vrai
        $this->app->bind(UpdateManager::class, fn () => $this->manager());
    }

    protected function tearDown(): void
    {
        $this->tearDownRelease();
        parent::tearDown();
    }

    private function admin(): User
    {
        return User::factory()->create(['role_id' => Role::where('name', 'admin')->value('id'), 'is_admin' => true]);
    }

    private function publish(array $apiOverrides = [], ?string $secretKey = null): void
    {
        [$zip, $signature] = $this->buildZip(['app/Old.php' => 'nouveau', 'app/New.php' => 'ajoute'], ['deleted' => ['app/Removed.php']], $secretKey);
        $this->fakeGithub($zip, $signature, '1.1.0', $apiOverrides);
    }

    public function test_only_administrators_reach_the_update_pages(): void
    {
        $student = User::factory()->create(['role_id' => Role::defaultUser()->id]);

        $this->get(route('admin.update.index'))->assertRedirect(route('login'));
        $this->post(route('admin.update.install'))->assertRedirect(route('login'));
        $this->actingAs($student)->get(route('admin.update.index'))->assertRedirect('/');
        $this->actingAs($student)->postJson(route('admin.update.install'))->assertRedirect('/');
    }

    public function test_the_page_shows_the_current_version_when_up_to_date(): void
    {
        $this->publish();
        config(['nova.version' => '1.1.0']);

        $this->actingAs($this->admin())->get(route('admin.update.index'))->assertOk()
            ->assertSee('update-version">v1.1.0', false)->assertSee('text-success fw-semibold"><i class="bi bi-check-circle-fill me-1"></i>Vous utilisez la dernière version.', false)
            ->assertDontSee('Nouvelle version');
    }

    public function test_the_page_says_when_nothing_is_published_yet(): void
    {
        Http::fake(['api.github.com/*' => Http::response([], 404)]);

        $this->actingAs($this->admin())->get(route('admin.update.index'))->assertOk()
            ->assertSee('v1.0.0')->assertSee("Aucune version n'a encore été publiée", false)->assertDontSee('dernière version');
    }

    public function test_the_notes_of_the_installed_version_are_read_once_and_escaped(): void
    {
        Http::fake(['api.github.com/repos/*/releases/tags/v1.0.0' => Http::sequence()
            ->push(['body' => '<script>alert(1)</script> Premiere version', 'published_at' => '2026-12-01T10:00:00Z'])
            ->push([], 500)]);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.update.index'))->assertOk()
            ->assertSee('Notes de la v1.0.0')->assertSee('data-notes-url="' . route('admin.update.notes') . '"', false);
        foreach ([1, 2] as $visit) {
            $this->actingAs($admin)->get(route('admin.update.notes'))->assertOk()
                ->assertSee('Publiée le 1 décembre 2026')->assertSee('&lt;script&gt;alert(1)&lt;/script&gt; Premiere version', false)
                ->assertDontSee('<script>alert(1)</script>', false)
                ->assertSee('href="https://github.com/' . config('nova.repo') . '/releases/tag/v1.0.0"', false);
        }
        $this->assertCount(1, Http::recorded(fn ($request) => str_contains($request->url(), '/releases/tags/')), 'notes lues une seule fois');
    }

    public function test_missing_notes_say_so_and_are_asked_again_an_hour_later(): void
    {
        Http::fake(['api.github.com/*' => Http::response(['message' => 'Not Found'], 404)]);
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.update.notes'))->assertOk()->assertSee('ne sont pas disponibles pour l');
        $this->actingAs($admin)->get(route('admin.update.notes'))->assertOk();
        Http::assertSentCount(1);
        $this->travel(61)->minutes();
        $this->actingAs($admin)->get(route('admin.update.notes'))->assertOk();
        Http::assertSentCount(2);
    }

    public function test_an_available_update_shows_its_changelog_escaped_and_the_download_button(): void
    {
        $this->publish(['body' => '<script>alert(1)</script> Nouveautes']);

        $this->actingAs($this->admin())->get(route('admin.update.index'))->assertOk()
            ->assertSeeInOrder(['Version installée : v1.0.0', 'v1.1.0', 'Nouvelle version', 'Nouveautés de la version 1.1.0'])
            ->assertSee("la base l'est aussi juste avant", false)
            ->assertSee('Télécharger la version 1.1.0')
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt; Nouveautes', false)->assertDontSee('<script>alert(1)</script>', false);
    }

    public function test_a_missing_signing_key_is_explained_and_blocks_the_download_button(): void
    {
        $this->publish();
        config(['nova.update_public_key' => '']);

        $html = $this->actingAs($this->admin())->get(route('admin.update.index'))->assertOk()
            ->assertSee('Mises à jour désactivées')->getContent();

        $this->assertMatchesRegularExpression('/data-update-route="[^"]*download"[^>]*disabled/s', $html);
    }

    public function test_the_full_flow_through_the_admin_endpoints(): void
    {
        $this->publish();
        $this->actingAs($this->admin());

        $this->postJson(route('admin.update.download'))->assertOk()->assertJsonPath('data.version', '1.1.0');
        $this->get(route('admin.update.index'))->assertSee('Installer la version 1.1.0');

        $this->postJson(route('admin.update.install'))->assertOk()->assertJsonPath('data.to', '1.1.0');
        $this->get(route('admin.update.index'))->assertSee('Mise à jour à finaliser')->assertSee('Terminer la mise à jour');

        $this->postJson(route('admin.update.finalize'))->assertOk()->assertSessionHas('success');
        $this->assertSame('nouveau', file_get_contents("{$this->siteDir}/app/Old.php"));
        $this->get(route('admin.update.index'))->assertSee('Revenir en arrière');

        $this->postJson(route('admin.update.restore'))->assertOk();
        $this->assertSame('ancien', file_get_contents("{$this->siteDir}/app/Old.php"));
    }

    public function test_failures_are_returned_as_readable_json_errors(): void
    {
        $this->publish(secretKey: base64_encode(sodium_crypto_sign_secretkey(sodium_crypto_sign_keypair())));
        $this->actingAs($this->admin());

        $this->postJson(route('admin.update.download'))->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'signature'));
        $this->postJson(route('admin.update.finalize'))->assertStatus(422)->assertJsonPath('message', 'Aucune mise à jour à finaliser.');
        $this->postJson(route('admin.update.restore'))->assertStatus(422);
    }

    public function test_unexpected_errors_do_not_leak_a_stack_trace(): void
    {
        $this->mock(UpdateManager::class)->shouldReceive('download')->andThrow(new \RuntimeException('boom'));

        $response = $this->actingAs($this->admin())->postJson(route('admin.update.download'))->assertStatus(500);

        $this->assertSame('Erreur inattendue : boom', $response->json('message'));
        $this->assertArrayNotHasKey('trace', $response->json());
    }

    public function test_the_check_button_forces_a_new_lookup(): void
    {
        $this->publish();
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.update.check'))->assertSessionHas('success', 'La version 1.1.0 est disponible.');

        Http::swap(new HttpFactory());
        Http::fake(['api.github.com/*' => Http::response([], 500)]);
        $this->post(route('admin.update.check'))->assertSessionHas('error');
    }

    public function test_the_sidebar_flags_an_available_update(): void
    {
        $this->publish();
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.update.index'));

        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Une nouvelle version est disponible');
    }

    public function test_the_hourly_check_announces_a_new_version_to_administrators_only(): void
    {
        $this->publish();
        $this->artisan('updates:check')->expectsOutputToContain('1.1.0')->assertSuccessful();

        // Sans ouvrir la page Mise a jour : le menu et le tableau de bord le savent deja
        $this->actingAs($this->admin())->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Une nouvelle version est disponible')
            ->assertSee('La version <strong>1.1.0</strong> de NovaCreneaux est disponible.', false);
        $this->actingAs($this->staff(['reservations.manage']))->get(route('admin.dashboard'))->assertOk()
            ->assertDontSee('de NovaCreneaux est disponible');
    }

    public function test_a_failed_check_keeps_the_last_known_version(): void
    {
        $this->publish();
        $this->artisan('updates:check')->assertSuccessful();

        Http::swap(new HttpFactory());
        Http::fake(['api.github.com/*' => Http::response([], 500)]);
        $this->artisan('updates:check')->assertFailed();

        $this->assertSame('1.1.0', app(UpdateManager::class)->availableVersion());
    }

    public function test_the_check_runs_every_hour(): void
    {
        $events = collect(app(Schedule::class)->events())->filter(fn ($event) => str_contains((string) $event->command, 'updates:check'));

        $this->assertCount(1, $events);
        $this->assertSame('0 * * * *', $events->first()->expression);
    }

    public function test_the_write_endpoints_are_rate_limited(): void
    {
        $this->publish();
        $this->actingAs($this->admin());

        $statuses = [];
        for ($i = 0; $i < 11; $i++) {
            $statuses[] = $this->postJson(route('admin.update.finalize'))->status();
        }

        $this->assertSame(422, $statuses[9]);
        $this->assertSame(429, $statuses[10]);
    }
}
