<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Backup\BackupOverview;
use App\Services\Scheduler\SchedulerCron;
use App\Services\Update\ReleaseClient;
use App\Services\Update\UpdateException;
use App\Services\Update\UpdateManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UpdateController extends Controller
{
    public function __construct(private UpdateManager $updates, private BackupOverview $backups) {}

    public function index(SchedulerCron $cron)
    {
        return view('admin.update.index', ['status' => $this->updates->status(), 'backup' => $this->backups->get(), 'scheduler' => $cron->warning()]);
    }

    /** Notes de la version installee (onglet de la page, charge a l'ouverture : la page n'attend pas GitHub). */
    public function notes(ReleaseClient $client)
    {
        $version = (string) config('nova.version');

        return view('admin.update._installed_notes', ['version' => $version, 'notes' => $client->notes($version)]);
    }

    /** Force une nouvelle lecture des releases GitHub. */
    public function check()
    {
        $status = $this->updates->status(true);

        if ($status['error']) {
            return back()->with('error', $status['error']);
        }

        return back()->with('success', $status['has_update'] ? "La version {$status['release']['version']} est disponible." : 'Vous utilisez déjà la dernière version.');
    }

    public function download(): JsonResponse
    {
        return $this->run(fn () => $this->updates->download(), 'Mise à jour téléchargée et signature vérifiée.');
    }

    public function install(Request $request): JsonResponse
    {
        return $this->run(fn () => $this->updates->install($request->boolean('backup_database', true)), 'Fichiers installés. Finalisation en cours...');
    }

    public function finalize(): JsonResponse
    {
        return $this->run(fn () => $this->updates->finalize(), 'Mise à jour terminée.', flash: true);
    }

    public function restore(Request $request): JsonResponse
    {
        $withDatabase = $request->boolean('restore_database');

        return $this->run(
            fn () => $this->updates->restore($withDatabase),
            $withDatabase ? 'Fichiers et base de données de la version précédente restaurés.' : 'Fichiers de la version précédente restaurés.',
            flash: true,
        );
    }

    /** Reponse JSON commune : un echec previsible devient un 422 avec un message lisible. */
    private function run(callable $action, string $success, bool $flash = false): JsonResponse
    {
        try {
            $data = $action();
        } catch (UpdateException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            report($e);
            return response()->json(['message' => 'Erreur inattendue : ' . $e->getMessage()], 500);
        }

        if ($flash) {
            session()->flash('success', $success);
        }

        return response()->json(['message' => $success, 'data' => $data]);
    }
}
