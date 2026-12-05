<?php

namespace App\Services\Scheduler;

use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\Process;

/**
 * Inscrit la tache planifiee du site (`php artisan schedule:run` chaque minute) dans le cron du compte qui fait
 * tourner PHP, depuis l'administration : l'administrateur n'a rien a taper sur le serveur. Les lignes deja presentes
 * sont gardees. Si le serveur l'interdit (fonctions d'execution coupees, `crontab` absent ou refuse), l'erreur
 * l'explique et la page donne la ligne a ajouter a la main.
 */
final class SchedulerCron
{
    private const TIMEOUT_SECONDS = 10;

    public function __construct(private SchedulerHeartbeat $heartbeat) {}

    /** @return array{last_run: ?\Carbon\CarbonImmutable, line: string}|null rien si la tache tourne */
    public function warning(): ?array
    {
        return $this->heartbeat->isRunning() ? null : ['last_run' => $this->heartbeat->lastRun(), 'line' => $this->line()];
    }

    /** Ligne du cron : le PHP en ligne de commande de la meme version que le site. */
    public function line(): string
    {
        return '* * * * * cd ' . escapeshellarg(base_path()) . ' && ' . escapeshellarg($this->php()) . ' artisan schedule:run >> /dev/null 2>&1';
    }

    /** @return bool vrai si la ligne a ete ajoutee, faux si le cron l'avait deja */
    public function install(): bool
    {
        $current = $this->read();
        if ($this->contains($current)) {
            return false;
        }

        $crontab = ($current === '' ? '' : rtrim($current) . "\n") . $this->line() . "\n";
        $result = $this->run(['crontab', '-'], $crontab);
        if ($result->failed()) {
            throw new SchedulerCronException('Le serveur a refusé la nouvelle tâche planifiée : ' . $this->reason($result->errorOutput()));
        }
        if (! $this->contains($this->read())) {
            throw new SchedulerCronException('La tâche planifiée n\'apparaît pas dans le cron après son ajout.');
        }

        return true;
    }

    /** Cron actuel du compte (vide s'il n'en a pas). */
    private function read(): string
    {
        $result = $this->run(['crontab', '-l']);
        if ($result->successful()) {
            return $result->output();
        }
        if (str_contains(strtolower($result->errorOutput()), 'no crontab')) {
            return '';
        }

        throw new SchedulerCronException('Lecture du cron impossible : ' . $this->reason($result->errorOutput()));
    }

    private function contains(string $crontab): bool
    {
        foreach (preg_split('/\R/', $crontab) as $line) {
            $line = trim($line);
            if ($line !== '' && ! str_starts_with($line, '#') && str_contains($line, 'schedule:run') && str_contains($line, base_path())) {
                return true;
            }
        }

        return false;
    }

    private function run(array $command, ?string $input = null): ProcessResult
    {
        try {
            $process = Process::timeout(self::TIMEOUT_SECONDS);

            return ($input === null ? $process : $process->input($input))->run($command);
        } catch (\Throwable $e) {
            // proc_open coupe par l'hebergeur, commande introuvable...
            throw new SchedulerCronException('Le serveur ne permet pas au site de modifier ses tâches planifiées (' . $this->reason($e->getMessage()) . ').', previous: $e);
        }
    }

    private function reason(string $message): string
    {
        $message = trim($message);

        return $message === '' ? 'aucune explication du serveur' : mb_substr($message, 0, 200);
    }

    /** PHP en ligne de commande : celui qui tourne deja en ligne de commande, sinon celui de la version du site. */
    private function php(): string
    {
        if (PHP_SAPI === 'cli') {
            return PHP_BINARY;
        }
        foreach ([PHP_BINDIR . '/php' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION, PHP_BINDIR . '/php'] as $candidate) {
            if (@is_executable($candidate)) {
                return $candidate;
            }
        }

        return 'php';
    }
}
