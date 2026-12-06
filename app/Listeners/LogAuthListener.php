<?php

namespace App\Listeners;

use App\Services\ActivityLogger;
use App\Support\RequestText;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Lockout;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Auth\Events\Registered;

/** Connexions, deconnexions, inscriptions, connexions refusees et bloquees (trop d'essais) dans le journal d'activite. */
class LogAuthListener
{
    public function handle(Login|Logout|Registered|Failed|Lockout $event): void
    {
        if ($event instanceof Lockout) {
            ActivityLogger::log("Connexion bloquée (trop d'essais)", RequestText::get($event->request, 'email') ?: null, userName: 'Inconnu');

            return;
        }
        if ($event instanceof Failed) {
            // Adresse saisie, qu'elle ait un compte ou non : plusieurs adresses depuis une meme IP signalent une attaque
            $email = $event->credentials['email'] ?? null;
            ActivityLogger::log('Connexion refusée', is_string($email) && $email !== '' ? $email : null, user: $event->user, userName: 'Inconnu');

            return;
        }

        $user = $event->user;
        if (! $event instanceof Logout && $user) {
            try {
                $updates = ['last_ip_address' => request()->ip()];
                if ($event instanceof Login) {
                    $updates['last_login_at'] = now();
                }
                $user->update($updates);
            } catch (\Throwable) {}
        }

        $action = match (true) {
            $event instanceof Login      => 'Connexion',
            $event instanceof Logout     => 'Déconnexion',
            $event instanceof Registered => 'Inscription',
        };
        ActivityLogger::log($action, $user?->email, user: $user, userName: 'Inconnu');
    }
}
