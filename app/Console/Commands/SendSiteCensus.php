<?php

namespace App\Console\Commands;

use App\Services\SiteCensus;
use Illuminate\Console\Command;

/** Envoi immediat du recensement (le planificateur l'envoie seul une fois par jour) : affiche ce qui part et le resultat. */
class SendSiteCensus extends Command
{
    protected $signature = 'census:send';

    protected $description = 'Envoie maintenant l\'adresse et la version du site à l\'auteur du logiciel (recensement)';

    public function handle(SiteCensus $census): int
    {
        foreach ($census->payload() as $key => $value) {
            $this->line("{$key} : {$value}");
        }

        $error = $census->send();
        if ($error !== null) {
            $this->error($error);

            return Command::FAILURE;
        }
        $this->info('Envoyé.');

        return Command::SUCCESS;
    }
}
