<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Ecrit une entree du journal d'activite avec la requete qui l'a produite : adresse IP, methode, adresse appelee et
 * navigateur (retrouver le chemin d'un attaquant). Hors requete (tache planifiee, commande), ces champs restent vides.
 */
class ActivityLogger
{
    /** Parametres d'adresse secrets (lien de reinitialisation, lien de confirmation) : l'adresse est ecrite sans eux. */
    private const SECRET_PARAMETERS = ['token', 'hash'];

    /**
     * @param array<string, array{old?: mixed, new?: mixed}> $changes detail affiche par l'oeil du journal (App\Support\ActivityChanges)
     * @param ?User $user compte concerne quand ce n'est pas le compte connecte (connexion, connexion refusee)
     */
    public static function log(string $action, ?string $context = null, array $changes = [], ?User $user = null, ?string $userName = null): void
    {
        try {
            $user ??= auth()->user();
            ActivityLog::create([
                'user_id'    => $user?->id,
                'user_name'  => mb_substr($user?->name ?? $userName ?? 'Système', 0, 255),
                // Longueurs des colonnes : sur MySQL strict, un texte trop long ferait perdre l'entree sans le dire
                'action'     => mb_substr($action, 0, 150),
                'context'    => $context === null ? null : mb_substr($context, 0, 500),
                'changes'    => $changes ?: null,
                'created_at' => now(),
            ] + self::requestDetails(request()));
        } catch (\Throwable) {
            // Ne jamais faire crasher l'app à cause des logs
        }
    }

    /** @return array{ip_address: ?string, method: ?string, url: ?string, user_agent: ?string} */
    private static function requestDetails(Request $request): array
    {
        $route = $request->route();
        if ($route === null) {
            return ['ip_address' => null, 'method' => null, 'url' => null, 'user_agent' => null];
        }
        $secret = array_intersect(self::SECRET_PARAMETERS, $route->parameterNames());

        return [
            'ip_address' => $request->ip(),
            'method'     => $request->method(),
            // Sans la partie apres "?" (filtres, signatures) ; modele de l'adresse quand elle contient un secret
            'url'        => mb_substr('/' . ltrim($secret ? $route->uri() : $request->path(), '/'), 0, 500),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 255) ?: null,
        ];
    }
}
