<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

/**
 * Recensement des sites installes : une fois par jour, le site envoie a l'auteur du logiciel son adresse, son nom, sa
 * version et celle de PHP (rien sur les comptes, les reservations ou les visiteurs). Actif par defaut, coupe par le
 * reglage site_census (Parametres > Securite). Rien ne part tant que nova.census_url est vide ou n'est pas en https.
 */
class SiteCensus
{
    /** Jour du dernier envoi reussi (AAAA-MM-JJ) : un seul envoi par jour. */
    private const SENT_ON = 'site_census_sent_on';

    /** Identifiant aleatoire du site : le meme site reste une seule ligne s'il change d'adresse. */
    private const INSTANCE_ID = 'site_census_id';

    public function __construct(private SettingService $settings) {}

    public function enabled(): bool
    {
        return str_starts_with(self::url(), 'https://') && setting('site_census', '1') === '1';
    }

    /** Tout ce qui est envoye, rien d'autre (decrit dans Parametres > Securite et par la commande census:send). */
    public function payload(): array
    {
        return [
            'id' => $this->instanceId(),
            'url' => (string) config('app.url'),
            'name' => (string) config('app.name'),
            'version' => (string) config('nova.version'),
            'php' => PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION,
        ];
    }

    /** Appele toutes les heures par le planificateur : envoie si rien n'est parti aujourd'hui. Ne leve jamais d'exception. */
    public function sendIfDue(): void
    {
        try {
            if ($this->enabled() && $this->settings->get(self::SENT_ON) !== now()->toDateString()) {
                $this->send();
            }
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /** @return ?string null si l'envoi a reussi, sinon la raison */
    public function send(): ?string
    {
        if (!$this->enabled()) {
            return 'Recensement désactivé.';
        }

        try {
            // Le tableur de reception repond a l'envoi par une redirection vers sa reponse : la suivre, en https seulement.
            // L'adresse est fixee par l'auteur dans la configuration, jamais saisie dans l'administration.
            $response = Http::connectTimeout(3)->timeout(10)
                ->withOptions(['allow_redirects' => ['max' => 2, 'protocols' => ['https']]])
                ->withUserAgent('NovaCreneaux/' . config('nova.version'))
                ->post(self::url(), $this->payload());
        } catch (\Throwable $e) {
            return 'Serveur injoignable : ' . $e->getMessage();
        }
        if (!$response->successful()) {
            return 'Le serveur a répondu avec le code ' . $response->status() . '.';
        }

        $this->settings->set(self::SENT_ON, now()->toDateString());

        return null;
    }

    private function instanceId(): string
    {
        $id = (string) $this->settings->get(self::INSTANCE_ID, '');
        if (!preg_match('/^[0-9a-f]{32}$/', $id)) {
            $id = bin2hex(random_bytes(16));
            $this->settings->set(self::INSTANCE_ID, $id);
        }

        return $id;
    }

    private static function url(): string
    {
        return (string) config('nova.census_url');
    }
}
