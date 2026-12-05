<?php

namespace App\Http\Middleware;

use App\Services\AdminAlerts;
use App\Services\Scheduler\SchedulerHeartbeat;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tache planifiee arretee : elle ne peut pas signaler sa propre panne, donc une visite le fait, apres l'envoi de la
 * reponse (au plus une verification toutes les 10 minutes). Les administrateurs recoivent un e-mail (AdminAlerts).
 */
class WatchSchedulerOnRequest
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        try {
            if ($request->is('install*') || !Cache::add('scheduler_watch_check', 1, 600)) {
                return;
            }

            $heartbeat = app(SchedulerHeartbeat::class);
            $alerts = app(AdminAlerts::class);
            if ($heartbeat->hasStopped()) {
                $alerts->raise(AdminAlerts::SCHEDULER_STOPPED, 'La tâche planifiée du serveur ne tourne plus',
                    'Elle n\'a pas tourné depuis le ' . $heartbeat->lastRun()->isoFormat('D MMMM YYYY à HH:mm') . '. Sans elle, la sauvegarde ne part '
                    . 'qu\'à la visite d\'une page, la recherche des mises à jour et les tâches des extensions s\'arrêtent. '
                    . 'Le bouton « Mettre en place » d\'Admin > Mise à jour la réinstalle.');
            } elseif ($heartbeat->isRunning()) {
                $alerts->resolve(AdminAlerts::SCHEDULER_STOPPED);
            }
        } catch (\Throwable $e) {
            // Cache indisponible : ne jamais gener la requete, ni remplir les logs (une fois par heure au plus)
            if (rescue(fn () => Cache::add('scheduler_watch_error', 1, 3600), true, false)) {
                report($e);
            }
        }
    }
}
