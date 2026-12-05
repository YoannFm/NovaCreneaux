<?php

namespace App\Services\Scheduler;

use Carbon\CarbonImmutable;

/**
 * La tache planifiee du serveur (cron qui lance `php artisan schedule:run` chaque minute) marque son passage dans un
 * fichier. Sans elle, la recherche des mises a jour et les taches des extensions ne tournent jamais, sans que rien ne
 * le montre : l'administrateur est prevenu. Un fichier plutot que le cache, que chaque mise a jour vide.
 */
final class SchedulerHeartbeat
{
    /** Au-dela, la tache est consideree comme arretee (elle passe chaque minute). */
    public const STALE_AFTER_MINUTES = 10;

    /** Au-dela, les administrateurs sont prevenus par e-mail (AdminAlerts) : laisse passer un redemarrage du serveur. */
    public const STOPPED_AFTER_MINUTES = 60;

    public function beat(): void
    {
        @touch(config('nova.scheduler_heartbeat'));
    }

    public function lastRun(): ?CarbonImmutable
    {
        $path = config('nova.scheduler_heartbeat');
        clearstatcache(true, $path);

        return is_file($path) ? CarbonImmutable::createFromTimestamp(filemtime($path), config('app.timezone')) : null;
    }

    public function isRunning(): bool
    {
        return $this->lastRun()?->greaterThan(now()->subMinutes(self::STALE_AFTER_MINUTES)) ?? false;
    }

    /** La tache a deja tourne puis s'est arretee depuis plus d'une heure (un site jamais equipe du cron n'est pas concerne). */
    public function hasStopped(): bool
    {
        return $this->lastRun()?->lessThan(now()->subMinutes(self::STOPPED_AFTER_MINUTES)) ?? false;
    }
}
