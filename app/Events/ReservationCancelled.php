<?php

namespace App\Events;

use App\Models\Reservation;

/** Reservation supprimee (deja effacee de la base), relations `user` et `slot.resource` chargees. */
final class ReservationCancelled implements SiteEvent
{
    public const BY_USER = 'user';
    public const BY_ADMIN = 'admin';

    /** @param  self::BY_*  $cancelledBy  le titulaire (site ou API) ou l'etablissement */
    public function __construct(public readonly Reservation $reservation, public readonly string $cancelledBy) {}
}
