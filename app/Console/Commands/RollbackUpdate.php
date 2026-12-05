<?php

namespace App\Console\Commands;

use App\Services\Update\UpdateException;
use App\Services\Update\UpdateManager;
use Illuminate\Console\Command;

/**
 * Retour a la version precedente sans passer par Admin > Mise a jour : la seule sortie si une version casse cet
 * ecran ou l'administration. Meme operation que le bouton « Revenir à la version précédente ».
 */
class RollbackUpdate extends Command
{
    protected $signature = 'update:rollback
        {--base : Restaurer aussi la base telle qu\'avant la mise à jour (tout ce qui a été saisi depuis est perdu)}
        {--force : Ne pas demander de confirmation}';

    protected $description = 'Revient à la version précédente du site (dernière sauvegarde de fichiers d\'une mise à jour)';

    public function handle(UpdateManager $updates): int
    {
        $backup = $updates->latestBackup();
        if ($backup === null) {
            $this->error('Aucune sauvegarde de fichiers : il n\'y a pas de version précédente à remettre.');

            return Command::FAILURE;
        }

        $withDatabase = (bool) $this->option('base');
        $this->line("Sauvegarde de fichiers : {$backup['name']}");
        $databaseBackup = $updates->rollbackDatabaseBackup();
        $this->line('Sauvegarde de la base : ' . ($databaseBackup ? $databaseBackup['name'] : 'aucune'));
        if ($withDatabase) {
            $this->warn('La base sera remise telle qu\'avant la mise à jour : tout ce qui a été saisi depuis sera perdu.');
        }

        if (!$this->option('force') && !$this->confirm('Revenir à la version précédente ?')) {
            $this->line('Rien n\'a été modifié.');

            return Command::FAILURE;
        }

        try {
            $result = $updates->restore($withDatabase);
        } catch (UpdateException $e) {
            $this->error($e->getMessage());

            return Command::FAILURE;
        }

        $this->info("Le site est revenu à la version {$result['from']}" . ($result['database_restored'] ? ', base de données comprise.' : ' (fichiers seulement).'));

        return Command::SUCCESS;
    }
}
