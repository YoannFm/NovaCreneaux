<?php

namespace App\Support;

use App\Models\User;
use App\Plugins\PluginManager;

/**
 * E-mails que chacun peut choisir de recevoir ou non (Profil > E-mails). La notification de la cloche reste toujours.
 * Les e-mails de securite (mot de passe oublie, confirmation de l'adresse, codes de double authentification,
 * changement d'adresse, suppression du compte) partent toujours : ils ne sont pas dans cette liste.
 *
 * Tant qu'une personne n'a pas enregistre ses choix, chaque e-mail suit son choix par defaut : celui de Parametres >
 * E-mail (reglage `mail_defaults`), sinon celui declare (oui pour le site, `default` de plugin.json pour une extension).
 */
final class MailPreferences
{
    public const RESERVATION_CONFIRMED = 'reservation_confirmed';
    public const CANCELLED_BY_ME = 'cancelled_by_me';
    public const CANCELLED_BY_ADMIN = 'cancelled_by_admin';
    public const SLOT_CHANGED = 'slot_changed';
    /** Reglage : choix par defaut fixes par l'administrateur (JSON cle => booleen). */
    public const DEFAULTS_SETTING = 'mail_defaults';

    /** cle => [libelle, precision] */
    public const LABELS = [
        self::RESERVATION_CONFIRMED => ['Confirmation de mes réservations', 'À chaque réservation, faite par vous ou par le personnel.'],
        self::CANCELLED_BY_ME => ['Confirmation de mes annulations', 'Quand vous annulez vous-même une réservation.'],
        self::CANCELLED_BY_ADMIN => ["Annulation par l'établissement", 'Réservation annulée par le personnel, créneau supprimé ou compte désactivé.'],
        self::SLOT_CHANGED => ["Changement d'horaire", "L'horaire d'un créneau que vous avez réservé a changé."],
    ];

    /** @return array<string, array{0: string, 1: string}> e-mails du site, puis ceux des extensions chargees (`id.cle`) */
    public static function all(): array
    {
        return self::LABELS + array_map(fn (array $mail) => [$mail[0], $mail[1]], app(PluginManager::class)->mails());
    }

    /**
     * Ceux que ce compte peut recevoir, donc choisir dans son profil : un e-mail d'extension reserve a une permission
     * (bilan pour le personnel, par exemple) n'est propose qu'aux comptes qui l'ont.
     *
     * @return array<string, array{0: string, 1: string}>
     */
    public static function for(User $user): array
    {
        return array_filter(self::all(), fn (string $key) => ($permission = self::permission($key)) === null || $user->hasPermission($permission), ARRAY_FILTER_USE_KEY);
    }

    /** Permission exigee pour recevoir cet e-mail (cle complete), ou null s'il s'adresse a tous. */
    public static function permission(string $key): ?string
    {
        return app(PluginManager::class)->mails()[$key][3] ?? null;
    }

    /** @return array<string, bool> choix par defaut de chaque e-mail connu */
    public static function defaults(): array
    {
        $declared = array_fill_keys(array_keys(self::LABELS), true)
            + array_map(fn (array $mail) => $mail[2], app(PluginManager::class)->mails());
        $chosen = json_decode((string) setting(self::DEFAULTS_SETTING, ''), true);

        return array_map('boolval', array_intersect_key(is_array($chosen) ? $chosen : [], $declared) + $declared);
    }

    /**
     * Choix d'une personne a enregistrer : un oui ou un non pour chaque e-mail de son formulaire ($shown, cles cochees
     * = oui). Les choix d'un e-mail absent du formulaire (extension desactivee, permission retiree) sont gardes.
     *
     * @param  list<string>  $shown
     * @return array<string, bool>
     */
    public static function choices(array $wanted, array $previous, array $shown): array
    {
        $choices = [];
        foreach ($shown as $key) {
            $choices[$key] = in_array($key, $wanted, true);
        }

        return $choices + array_diff_key($previous, $choices);
    }
}
