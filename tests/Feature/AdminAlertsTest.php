<?php

namespace Tests\Feature;

use App\Http\Middleware\WatchSchedulerOnRequest;
use App\Mail\AdminAlert;
use App\Models\User;
use App\Services\AdminAlerts;
use App\Services\Backup\AutomaticBackup;
use App\Services\Backup\BackupManager;
use App\Services\Backup\BackupSettings;
use App\Services\Backup\DatabaseDumper;
use App\Services\SettingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\CreatesStaff;
use Tests\TestCase;

/** Pannes signalees aux administrateurs par e-mail : une fois par panne, jamais aux autres comptes. */
class AdminAlertsTest extends TestCase
{
    use CreatesStaff, RefreshDatabase;

    private string $dir;

    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
        $this->dir = sys_get_temp_dir() . '/nc-alerts-' . bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->dir);
        parent::tearDown();
    }

    private function backup(bool $fails): ?array
    {
        $dumper = $fails ? new class extends DatabaseDumper {
            public function dump(string $path, ?string $connection = null): void
            {
                throw new \RuntimeException('disque plein');
            }
        } : new DatabaseDumper();
        app(SettingService::class)->set('backup_last_attempt_at', '');

        return (new AutomaticBackup(new BackupManager($dumper, $this->dir), app(BackupSettings::class), app(AdminAlerts::class)))->runIfDue();
    }

    private function visit(): void
    {
        Cache::forget('scheduler_watch_check');
        (new WatchSchedulerOnRequest())->terminate(Request::create('/'), new Response());
    }

    public function test_a_failed_backup_warns_each_active_administrator_once_until_it_succeeds_again(): void
    {
        $admins = [$this->admin(), $this->admin()];
        $inactive = $this->admin();
        $inactive->update(['is_active' => false]);
        $student = $this->student();

        $this->backup(fails: true);
        $this->backup(fails: true);

        Mail::assertSentCount(2);
        foreach ($admins as $admin) {
            // Chacun recoit le sien, sans l'adresse des autres
            Mail::assertSent(AdminAlert::class, fn (AdminAlert $mail) => $mail->hasTo($admin->email) && count($mail->to) === 1
                && $mail->title === 'La sauvegarde automatique de la base a échoué');
        }
        Mail::assertNotSent(AdminAlert::class, fn (AdminAlert $mail) => $mail->hasTo($inactive->email) || $mail->hasTo($student->email));

        $this->assertNotNull($this->backup(fails: false));
        $this->backup(fails: true);

        Mail::assertSentCount(4);
    }

    public function test_the_alert_renders_with_the_link_to_the_update_page(): void
    {
        $html = (new AdminAlert('La sauvegarde automatique de la base a échoué', 'Espace disque insuffisant.'))->render();

        $this->assertStringContainsString('Espace disque insuffisant.', $html);
        $this->assertStringContainsString(route('admin.update.index'), $html);
    }

    public function test_alerts_can_be_turned_off_in_the_mail_settings(): void
    {
        $this->actingAs($this->admin())->get(route('admin.settings.mail'))->assertOk()->assertSee('notify_admin_alerts');
        $this->post(route('admin.settings.mail.update'), ['mail_driver' => 'disabled', 'notify_admin_alerts' => '0'])->assertSessionHasNoErrors();
        $this->assertSame('0', setting('notify_admin_alerts'));

        $this->backup(fails: true);

        Mail::assertNothingSent();
    }

    public function test_a_scheduler_that_stopped_for_more_than_an_hour_is_reported_once_then_again_after_it_ran(): void
    {
        $this->admin();
        $heartbeat = config('nova.scheduler_heartbeat');
        touch($heartbeat, now()->subMinutes(61)->getTimestamp());

        $this->visit();
        $this->visit();
        Mail::assertSent(AdminAlert::class, fn (AdminAlert $mail) => $mail->title === 'La tâche planifiée du serveur ne tourne plus');
        Mail::assertSentCount(1);

        touch($heartbeat);
        $this->visit();
        touch($heartbeat, now()->subHours(2)->getTimestamp());
        $this->visit();

        Mail::assertSentCount(2);
    }

    public function test_a_site_whose_scheduler_never_ran_or_stopped_briefly_is_not_reported(): void
    {
        $this->admin();
        $this->visit();

        touch(config('nova.scheduler_heartbeat'), now()->subMinutes(30)->getTimestamp());
        $this->visit();

        Mail::assertNothingSent();
    }

    public function test_the_check_runs_after_a_real_request_at_most_every_ten_minutes(): void
    {
        $this->admin();
        touch(config('nova.scheduler_heartbeat'), now()->subHours(3)->getTimestamp());
        Cache::put('scheduler_watch_check', 1, 600);

        $this->get(route('login'))->assertOk();
        Mail::assertNothingSent();

        Cache::forget('scheduler_watch_check');
        $this->get(route('login'))->assertOk();
        Mail::assertSentCount(1);
    }
}
