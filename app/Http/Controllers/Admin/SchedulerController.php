<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use App\Services\Scheduler\SchedulerCron;
use App\Services\Scheduler\SchedulerCronException;
use Illuminate\Http\RedirectResponse;

/** Bouton « Mettre en place » de l'avertissement de la tache planifiee (administrateurs seulement). */
class SchedulerController extends Controller
{
    public function install(SchedulerCron $cron): RedirectResponse
    {
        try {
            $added = $cron->install();
        } catch (SchedulerCronException $e) {
            ActivityLogger::log('Tâche planifiée : mise en place impossible', $e->getMessage());

            return back()->with('error', $e->getMessage() . ' Ajoutez à la main la ligne donnée sous « Le faire à la main ».');
        }

        if (! $added) {
            return back()->with('warning', 'La tâche planifiée est déjà inscrite dans le cron. Rechargez la page dans une minute : si l\'avertissement est toujours là, vérifiez que le service cron du serveur est démarré.');
        }
        ActivityLogger::log('Tâche planifiée mise en place', $cron->line());

        return back()->with('success', 'Tâche planifiée mise en place. Elle démarre dans la minute : l\'avertissement disparaîtra au prochain passage.');
    }
}
