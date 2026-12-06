<?php

namespace App\Services;

use App\Mail\AdminAlert;
use App\Models\User;
use Illuminate\Support\Facades\Mail;

/**
 * Previent par e-mail les administrateurs actifs d'une panne que personne ne verrait sans ouvrir l'administration
 * (sauvegarde automatique en echec, tache planifiee arretee, adresse IP bloquee). Un seul e-mail par panne : il repart seulement apres
 * le retour a la normale (resolve). Reglage notify_admin_alerts (Parametres > E-mail, oui par defaut).
 * Ne leve jamais d'exception : appele depuis une tache planifiee ou apres l'envoi d'une reponse.
 */
class AdminAlerts
{
    public const BACKUP_FAILED = 'backup_failed';
    public const SCHEDULER_STOPPED = 'scheduler_stopped';
    /** Adresse IP bloquee apres trop de connexions refusees (Security\IpBlocker) ; resolue quand plus aucune ne l'est. */
    public const IP_BLOCKED = 'ip_blocked';

    public function __construct(private SettingService $settings) {}

    public function raise(string $incident, string $title, string $detail): void
    {
        try {
            if ($this->isOpen($incident)) {
                return;
            }
            // Marquee avant l'envoi : deux processus ne previennent pas deux fois de la meme panne
            $this->settings->set(self::stateKey($incident), '1');
            if ($this->settings->get('notify_admin_alerts', '1') !== '1') {
                return;
            }

            // Un e-mail par administrateur (un meme Mailable garderait les destinataires precedents)
            User::where('is_admin', true)->where('is_active', true)->pluck('email')
                ->each(function (string $email) use ($title, $detail) {
                    try {
                        Mail::to($email)->send(new AdminAlert($title, $detail));
                    } catch (\Throwable $e) {
                        report($e);
                    }
                });
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** Retour a la normale : la prochaine panne du meme type sera signalee. */
    public function resolve(string $incident): void
    {
        try {
            if ($this->isOpen($incident)) {
                $this->settings->set(self::stateKey($incident), '');
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    public function isOpen(string $incident): bool
    {
        return $this->settings->get(self::stateKey($incident)) === '1';
    }

    private static function stateKey(string $incident): string
    {
        return "alert_open_{$incident}";
    }
}
