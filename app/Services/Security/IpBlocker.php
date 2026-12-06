<?php

namespace App\Services\Security;

use App\Models\BlockedIp;
use App\Services\ActivityLogger;
use App\Services\AdminAlerts;
use App\Services\SettingService;
use Carbon\CarbonInterval;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Bloque une adresse IP qui accumule les connexions refusees : FAILURES echecs en WINDOW_MINUTES minutes, quel que soit
 * le compte vise (essais d'une liste de mots de passe sur beaucoup de comptes). Le blocage ne touche que les pages de
 * connexion, d'inscription et de mot de passe (Middleware\BlockSuspiciousIps) ; les comptes deja connectes ne sont pas
 * touches. Jamais de blocage definitif : la duree croit a chaque nouveau blocage (BLOCK_MINUTES, de 5 minutes a
 * 3 semaines au plus) et repart du debut apres FORGET_AFTER_DAYS jours sans blocage. Le seuil est haut : une classe
 * entiere arrive avec l'IP de l'etablissement, et chaque compte est deja limite a quelques essais par minute.
 * Reglage `ip_block_enabled` (Parametres > Securite, oui par defaut) ; un administrateur peut debloquer.
 */
class IpBlocker
{
    public const FAILURES = 50;
    public const WINDOW_MINUTES = 15;
    /** Duree de chaque blocage successif ; le dernier palier est le maximum. */
    public const BLOCK_MINUTES = [5, 30, 120, 720, 1440, 4320, 10080, 30240];
    public const FORGET_AFTER_DAYS = 21;

    public function __construct(private SettingService $settings, private AdminAlerts $alerts) {}

    public function enabled(): bool
    {
        return $this->settings->get('ip_block_enabled', '1') === '1';
    }

    /** Une connexion refusee depuis $ip ; bloque l'adresse au seuil. */
    public function recordFailure(?string $ip): void
    {
        if ($ip === null || ! $this->enabled()) {
            return;
        }
        $key = 'failed-logins|' . $ip;
        RateLimiter::hit($key, self::WINDOW_MINUTES * 60);
        if (RateLimiter::attempts($key) >= self::FAILURES) {
            RateLimiter::clear($key);
            $this->block($ip);
        }
    }

    public function isBlocked(?string $ip): bool
    {
        try {
            return $ip !== null && $this->enabled() && BlockedIp::active()->where('ip', $ip)->exists();
        } catch (\Throwable) {
            return false; // base indisponible (installation) : on ne bloque personne
        }
    }

    public function unblock(BlockedIp $blocked): void
    {
        $blocked->delete();
        ActivityLogger::log('Adresse IP débloquée', $blocked->ip);
        if (! BlockedIp::active()->exists()) {
            $this->alerts->resolve(AdminAlerts::IP_BLOCKED);
        }
    }

    private function block(string $ip): void
    {
        $reason = self::FAILURES . ' connexions refusées en ' . self::WINDOW_MINUTES . ' minutes';
        // Une vague d'attaque = un seul e-mail : l'alerte n'est rouverte que si aucune autre adresse n'etait bloquee
        if (! BlockedIp::active()->where('ip', '!=', $ip)->exists()) {
            $this->alerts->resolve(AdminAlerts::IP_BLOCKED);
        }
        $forgotten = now()->subDays(self::FORGET_AFTER_DAYS);
        BlockedIp::where('blocked_until', '<', $forgotten)->delete();
        $strikes = (BlockedIp::where('ip', $ip)->value('strikes') ?? 0) + 1;
        $minutes = self::BLOCK_MINUTES[min($strikes, count(self::BLOCK_MINUTES)) - 1];
        BlockedIp::updateOrCreate(['ip' => $ip], ['reason' => $reason, 'strikes' => $strikes, 'blocked_until' => now()->addMinutes($minutes)]);

        $duration = self::duration($minutes);
        ActivityLogger::log('Adresse IP bloquée', "{$ip} : {$reason}, bloquée {$duration} (blocage n° {$strikes})");
        $this->alerts->raise(AdminAlerts::IP_BLOCKED, 'Adresse IP bloquée',
            "L'adresse {$ip} a été bloquée sur les pages de connexion pendant {$duration} ({$reason}, blocage n° {$strikes}). "
            . "Détail dans Activité ; déblocage dans Paramètres > Sécurité.");
    }

    /** « 5 minutes », « 2 heures », « 3 semaines ». */
    public static function duration(int $minutes): string
    {
        return CarbonInterval::minutes($minutes)->cascade()->locale('fr')->forHumans();
    }
}
