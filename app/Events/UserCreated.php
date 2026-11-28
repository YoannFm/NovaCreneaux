<?php

namespace App\Events;

use App\Models\User;

/** Compte cree (inscription, administration, import, connexion de l'etablissement, installation). */
final class UserCreated implements SiteEvent
{
    public function __construct(public readonly User $user) {}
}
