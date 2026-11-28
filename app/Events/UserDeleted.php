<?php

namespace App\Events;

use App\Models\User;

/** Compte supprime (deja efface de la base). */
final class UserDeleted implements SiteEvent
{
    public const BY_SELF = 'self';
    public const BY_ADMIN = 'admin';
    public const BY_SYSTEM = 'system';

    /** @param  self::BY_*  $deletedBy  le titulaire, un administrateur, ou le systeme (commande, nettoyage) */
    public function __construct(public readonly User $user, public readonly string $deletedBy) {}
}
