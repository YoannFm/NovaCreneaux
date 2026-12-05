{{-- Tache planifiee du serveur arretee ou absente (SchedulerCron::warning) : administrateurs seulement --}}
<div class="alert alert-warning" role="alert">
    <div class="d-flex flex-wrap align-items-center gap-2">
        <span class="me-auto">
            <i class="bi bi-alarm me-1"></i>
            <strong>La tâche planifiée du serveur ne tourne pas</strong>
            ({{ $scheduler['last_run'] ? 'dernier passage le ' . $scheduler['last_run']->format('d/m/Y à H:i') : 'aucun passage enregistré' }}).
            Sans elle, le site ne cherche pas les nouvelles versions et les tâches des extensions ne s'exécutent pas.
        </span>
        <form method="POST" action="{{ route('admin.scheduler.install') }}"
              onsubmit="return confirm('Ajouter la tâche planifiée du site au cron du serveur ? Les tâches déjà présentes sont gardées.')">
            @csrf
            <button type="submit" class="btn btn-sm btn-primary"><i class="bi bi-magic me-1"></i> Mettre en place</button>
        </form>
    </div>
    <details class="small mt-2">
        <summary>Le faire à la main</summary>
        Si le serveur refuse, ajoutez cette ligne aux tâches cron du compte qui fait tourner le site :
        <code class="d-block mt-1 text-break">{{ $scheduler['line'] }}</code>
    </details>
</div>
