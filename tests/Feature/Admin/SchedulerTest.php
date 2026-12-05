<?php

namespace Tests\Feature\Admin;

use App\Services\Scheduler\SchedulerCron;
use App\Services\Scheduler\SchedulerHeartbeat;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Process\PendingProcess;
use Illuminate\Support\Facades\Process;
use Tests\Support\CreatesStaff;
use Tests\TestCase;

class SchedulerTest extends TestCase
{
    use CreatesStaff, RefreshDatabase;

    private const WARNING = 'La tâche planifiée du serveur ne tourne pas';

    /** Cron simule : `crontab -l` lit $crontab, `crontab -` le remplace (rien n'est touche sur la machine). */
    private ?string $crontab = null;

    /** @var list<string> */
    private array $written = [];

    private function fakeCron(int $writeExitCode = 0): void
    {
        Process::fake(function (PendingProcess $process) use ($writeExitCode) {
            if ($process->command === ['crontab', '-l']) {
                return $this->crontab === null
                    ? Process::result(errorOutput: 'no crontab for www-data', exitCode: 1)
                    : Process::result(output: $this->crontab);
            }
            $this->written[] = $process->input;
            if ($writeExitCode === 0) {
                $this->crontab = $process->input;
            }

            return Process::result(errorOutput: $writeExitCode ? 'crontab: permission denied' : '', exitCode: $writeExitCode);
        });
    }

    public function test_the_scheduler_marks_each_minute(): void
    {
        $event = collect(app(Schedule::class)->events())->firstWhere('description', 'scheduler-heartbeat');
        $this->assertSame('* * * * *', $event->expression);

        $this->assertFalse(app(SchedulerHeartbeat::class)->isRunning());
        $event->run(app());
        $this->assertTrue(app(SchedulerHeartbeat::class)->isRunning());
    }

    public function test_administrators_are_warned_until_the_scheduler_runs(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertOk()->assertSee(self::WARNING)->assertSee('aucun passage enregistré')
            ->assertSee(route('admin.scheduler.install'), false)->assertSee(app(SchedulerCron::class)->line());
        $this->get(route('admin.update.index'))->assertOk()->assertSee(self::WARNING);
        $this->actingAs($this->staff(['reservations.manage']))->get(route('admin.dashboard'))->assertOk()->assertDontSee(self::WARNING);

        // Arretee depuis une heure : la date du dernier passage
        touch(config('nova.scheduler_heartbeat'), now()->subHour()->getTimestamp());
        $this->actingAs($admin)->get(route('admin.dashboard'))->assertSee(self::WARNING)->assertSee('dernier passage le');

        app(SchedulerHeartbeat::class)->beat();
        $this->get(route('admin.dashboard'))->assertOk()->assertDontSee(self::WARNING);
        $this->get(route('admin.update.index'))->assertOk()->assertDontSee(self::WARNING);
    }

    public function test_the_button_adds_the_line_and_keeps_the_other_tasks(): void
    {
        $this->crontab = "MAILTO=\"\"\n30 2 * * * /usr/local/bin/autre-tache\n";
        $this->fakeCron();

        $this->actingAs($this->admin())->from(route('admin.dashboard'))->post(route('admin.scheduler.install'))
            ->assertRedirect(route('admin.dashboard'))->assertSessionHas('success');

        $line = app(SchedulerCron::class)->line();
        $this->assertSame(["MAILTO=\"\"\n30 2 * * * /usr/local/bin/autre-tache\n{$line}\n"], $this->written);
        $this->assertStringContainsString('cd ' . escapeshellarg(base_path()) . ' && ', $line);
        $this->assertStringEndsWith(' artisan schedule:run >> /dev/null 2>&1', $line);
        $this->assertDatabaseHas('activity_logs', ['action' => 'Tâche planifiée mise en place']);
    }

    public function test_a_line_already_there_is_not_added_twice(): void
    {
        $this->crontab = '* * * * * cd ' . base_path() . " && php8.5 artisan schedule:run >> /dev/null 2>&1\n";
        $this->fakeCron();

        $this->actingAs($this->admin())->post(route('admin.scheduler.install'))->assertSessionHas('warning');
        $this->assertSame([], $this->written, 'rien n\'est reecrit');
    }

    public function test_an_account_without_crontab_gets_one(): void
    {
        $this->fakeCron();

        $this->actingAs($this->admin())->post(route('admin.scheduler.install'))->assertSessionHas('success');
        $this->assertSame([app(SchedulerCron::class)->line() . "\n"], $this->written);
    }

    public function test_a_refusal_of_the_server_is_explained(): void
    {
        $this->fakeCron(writeExitCode: 1);

        $this->actingAs($this->admin())->post(route('admin.scheduler.install'))
            ->assertSessionHas('error', fn (string $message) => str_contains($message, 'permission denied') && str_contains($message, 'Le faire à la main'));
        $this->assertDatabaseHas('activity_logs', ['action' => 'Tâche planifiée : mise en place impossible']);
    }

    public function test_a_server_without_process_functions_is_explained(): void
    {
        Process::fake(fn () => throw new \RuntimeException('proc_open() has been disabled for security reasons'));

        $this->actingAs($this->admin())->post(route('admin.scheduler.install'))
            ->assertSessionHas('error', fn (string $message) => str_contains($message, 'ne permet pas') && str_contains($message, 'proc_open'));
    }

    public function test_only_administrators_can_install_it(): void
    {
        $this->fakeCron();

        $this->actingAs($this->staff(['reservations.manage']))->post(route('admin.scheduler.install'))->assertRedirect();
        $this->assertSame([], $this->written);
    }
}
