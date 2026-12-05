<?php

use App\Console\Commands\CheckForUpdates;
use App\Console\Commands\DeliverWebhooks;
use App\Console\Commands\PurgeOldLogs;
use App\Console\Commands\RunScheduledBackup;
use App\Services\Scheduler\SchedulerHeartbeat;
use App\Services\SiteCensus;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command(PurgeOldLogs::class)->daily();
// Avec le cron du serveur, la sauvegarde part exactement a l'heure choisie dans Admin > Mise a jour
Schedule::command(RunScheduledBackup::class)->everyMinute()->withoutOverlapping();
// Webhooks en attente et nouveaux essais
Schedule::command(DeliverWebhooks::class)->everyMinute()->withoutOverlapping();
// Nouvelle version publiee : pastille du menu Mise a jour et message du tableau de bord (rien n'est installe seul)
Schedule::command(CheckForUpdates::class)->hourly()->withoutOverlapping();
// Preuve que le cron tourne : sans elle, Admin > Mise a jour et le tableau de bord previennent l'administrateur
Schedule::call(fn (SchedulerHeartbeat $heartbeat) => $heartbeat->beat())->everyMinute()->name('scheduler-heartbeat');
// Recensement (Parametres > Securite) : adresse et version du site, une fois par jour, rien si le reglage est coupe
Schedule::call(fn (SiteCensus $census) => $census->sendIfDue())->hourly()->name('site-census');
