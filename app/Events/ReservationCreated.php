<?php

namespace App\Events;

use App\Models\Reservation;

/** Reservation enregistree (site, API ou personnel), relations `user` et `slot.resource` chargees. */
final class ReservationCreated implements SiteEvent
{
    public function __construct(public readonly Reservation $reservation) {}
}
