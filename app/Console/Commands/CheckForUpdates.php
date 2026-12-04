<?php
namespace App\Console\Commands;
use App\Services\Update\ReleaseClient;
use Illuminate\Console\Command;

/** Recherche horaire d'une nouvelle version (planificateur) : le menu et le tableau de bord previennent les administrateurs. */
class CheckForUpdates extends Command
{
    protected $signature = 'updates:check';
    protected $description = 'Cherche une nouvelle version publiée (rien n\'est installé)';

    public function handle(ReleaseClient $client): int
    {
        $result = $client->check(true);
        if ($result['error'] !== null) {
            $this->warn($result['error']);

            return Command::FAILURE;
        }
        $this->info($result['release'] ? "Dernière version publiée : {$result['release']['version']}." : 'Aucune version publiée.');

        return Command::SUCCESS;
    }
}
