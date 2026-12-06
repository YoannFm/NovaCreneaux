<?php

namespace Tests\Feature\Security;

use App\Mail\AdminAlert;
use App\Models\ActivityLog;
use App\Models\BlockedIp;
use App\Services\Security\IpBlocker;
use App\Services\SettingService;
use App\Support\Permission;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Support\CreatesStaff;
use Tests\TestCase;

/** Journal detaille (adresse, page, navigateur, acces refuses) et blocage d'une IP qui multiplie les connexions refusees. */
class AttackTraceTest extends TestCase
{
    use CreatesStaff, RefreshDatabase;

    private const ATTACKER = '203.0.113.7';

    private function failLogin(string $email, string $ip = self::ATTACKER)
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $ip])->withHeader('User-Agent', 'Robot/1.0')
            ->post(route('login'), ['email' => $email, 'password' => 'mauvais']);
    }

    public function test_a_refused_login_keeps_the_address_the_page_and_the_browser(): void
    {
        $lea = $this->student(['email' => 'lea@exemple.fr']);
        $this->failLogin('lea@exemple.fr');
        $this->failLogin('personne@exemple.fr');

        $known = ActivityLog::where('action', 'Connexion refusée')->where('context', 'lea@exemple.fr')->sole();
        $this->assertSame([$lea->id, $lea->name, self::ATTACKER, 'POST', '/login', 'Robot/1.0'],
            [$known->user_id, $known->user_name, $known->ip_address, $known->method, $known->url, $known->user_agent]);
        $this->assertSame('Inconnu', ActivityLog::where('context', 'personne@exemple.fr')->value('user_name'));
    }

    public function test_a_secret_in_the_address_and_the_query_string_are_never_written(): void
    {
        \Illuminate\Support\Facades\Route::middleware('web')->get('/essai-lien/{token}', fn () => \App\Services\ActivityLogger::log('Essai'));
        \Illuminate\Support\Facades\Route::middleware('web')->get('/essai-page/{page}', fn () => \App\Services\ActivityLogger::log('Essai'));
        $this->get('/essai-lien/secret-du-lien?signature=abc');
        $this->get('/essai-page/12?signature=abc');

        $this->assertSame(['/essai-lien/{token}', '/essai-page/12'], ActivityLog::orderBy('id')->pluck('url')->all());
    }

    public function test_an_account_exploring_the_administration_is_logged_once_per_page(): void
    {
        $student = $this->student();
        $staff = $this->staff([Permission::RESERVATIONS]);
        foreach ([1, 2] as $visit) {
            $this->actingAs($student)->get(route('admin.users.index'));
            $this->actingAs($staff)->get(route('admin.users.index'));
            $this->actingAs($staff)->get(route('admin.settings.general'));
        }

        $denied = ActivityLog::where('action', 'Accès refusé')->get();
        $this->assertEqualsCanonicalizing([
            [$student->id, "Compte sans accès à l'administration", '/admin/users'],
            [$staff->id, 'Permission manquante : ' . Permission::USERS, '/admin/users'],
            [$staff->id, 'Section réservée aux administrateurs', '/admin/settings/general'],
        ], $denied->map(fn (ActivityLog $log) => [$log->user_id, $log->context, $log->url])->all());
    }

    public function test_the_journal_links_the_account_and_filters_by_address(): void
    {
        $admin = $this->admin();
        $lea = $this->student(['email' => 'lea@exemple.fr']);
        $this->failLogin('lea@exemple.fr');
        $this->failLogin('autre@exemple.fr', '198.51.100.9');

        $this->actingAs($admin)->get(route('admin.logs.index', ['ip' => self::ATTACKER]))->assertOk()
            ->assertSee('href="' . route('admin.users.edit', $lea) . '"', false)
            ->assertSee('lea@exemple.fr')->assertDontSee('autre@exemple.fr')
            ->assertSee('POST /login')->assertSee('Robot/1.0');
        // Sans le droit de gerer les comptes : le nom n'est pas un lien
        $this->actingAs($this->staff([Permission::LOGS]))->get(route('admin.logs.index'))->assertOk()
            ->assertDontSee('href="' . route('admin.users.edit', $lea) . '"', false);
    }

    public function test_entries_and_their_addresses_are_kept_180_days(): void
    {
        $this->failLogin('lea@exemple.fr');
        $this->travel(ActivityLog::KEEP_DAYS - 10)->days();
        $this->failLogin('lea@exemple.fr');
        $this->travel(11)->days();
        $this->artisan('logs:purge')->assertSuccessful();

        $this->assertSame([self::ATTACKER], ActivityLog::pluck('ip_address')->all());
    }

    public function test_an_address_that_insists_is_blocked_then_unblocked_by_an_administrator(): void
    {
        Mail::fake();
        $admin = $this->admin();
        foreach (range(1, IpBlocker::FAILURES) as $n) {
            $this->failLogin("compte{$n}@exemple.fr");
        }

        $this->withServerVariables(['REMOTE_ADDR' => self::ATTACKER])->get(route('login'))
            ->assertStatus(429)->assertSee('Trop de connexions refusées depuis votre réseau');
        $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.9'])->get(route('login'))->assertOk();
        $this->assertTrue(ActivityLog::where('action', 'Adresse IP bloquée')->where('context', 'like', self::ATTACKER . '%')->exists());
        Mail::assertSent(AdminAlert::class, 1);
        // Une seconde adresse dans la meme vague : pas de nouvel e-mail
        foreach (range(1, IpBlocker::FAILURES) as $n) {
            $this->failLogin("autre{$n}@exemple.fr", '198.51.100.9');
        }
        Mail::assertSent(AdminAlert::class, 1);

        $blocked = BlockedIp::where('ip', self::ATTACKER)->sole();
        $this->actingAs($admin)->get(route('admin.settings.security'))->assertOk()->assertSee(self::ATTACKER)->assertSee('Débloquer');
        $this->actingAs($admin)->delete(route('admin.settings.security.blocked-ips.destroy', $blocked))->assertSessionHas('success');
        auth()->logout();
        $this->withServerVariables(['REMOTE_ADDR' => self::ATTACKER])->get(route('login'))->assertOk();
        $this->assertTrue(ActivityLog::where('action', 'Adresse IP débloquée')->where('context', self::ATTACKER)->exists());
    }

    public function test_blocks_expire_and_the_setting_turns_them_off(): void
    {
        foreach (range(1, IpBlocker::FAILURES) as $n) {
            $this->failLogin("compte{$n}@exemple.fr");
        }
        $this->travel(IpBlocker::BLOCK_MINUTES[0] + 1)->minutes();
        $this->withServerVariables(['REMOTE_ADDR' => self::ATTACKER])->get(route('login'))->assertOk();

        app(SettingService::class)->set('ip_block_enabled', '0');
        foreach (range(1, IpBlocker::FAILURES) as $n) {
            $this->failLogin("nouveau{$n}@exemple.fr");
        }
        $this->withServerVariables(['REMOTE_ADDR' => self::ATTACKER])->get(route('login'))->assertOk();
    }

    public function test_each_new_block_lasts_longer_up_to_three_weeks_and_is_forgotten_after_three_quiet_weeks(): void
    {
        // Le chemin d'une connexion refusee est couvert ci-dessus : ici, le service seul (550 connexions sinon)
        $insist = function (): int {
            foreach (range(1, IpBlocker::FAILURES) as $n) {
                app(IpBlocker::class)->recordFailure(self::ATTACKER);
            }
            $blocked = BlockedIp::where('ip', self::ATTACKER)->sole();
            $minutes = (int) round(now()->diffInMinutes($blocked->blocked_until));
            $this->travelTo($blocked->blocked_until->copy()->addMinute());

            return $minutes;
        };

        $durations = array_map(fn () => $insist(), range(1, count(IpBlocker::BLOCK_MINUTES) + 2));

        // Jamais definitif : 5 minutes d'abord, puis chaque recidive plus longue, plafonnee a 3 semaines
        $this->assertSame([...IpBlocker::BLOCK_MINUTES, 30240, 30240], $durations);
        $this->assertSame(3 * 7 * 24 * 60, max($durations));
        $this->assertTrue(ActivityLog::where('action', 'Adresse IP bloquée')->where('context', 'like', '%bloquée 3 semaines (blocage n° 10)')->exists());

        $this->travel(IpBlocker::FORGET_AFTER_DAYS + 1)->days();
        $this->assertSame(IpBlocker::BLOCK_MINUTES[0], $insist(), 'trois semaines sans blocage : on repart du debut');
    }

    public function test_the_security_page_saves_the_setting(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get(route('admin.settings.security'))->assertOk()->assertSee('id="ip_block_enabled"', false);
        $this->actingAs($admin)->post(route('admin.settings.security.update'), ['force_email_verification' => '0'])->assertRedirect();

        $this->assertSame('0', app(SettingService::class)->get('ip_block_enabled'));
    }
}
