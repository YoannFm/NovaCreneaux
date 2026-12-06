<?php

namespace App\Support;

/**
 * Forme d'un identifiant numerique dans une adresse. `whereNumber` accepte n'importe quelle longueur : au-dela de
 * PHP_INT_MAX, un parametre de controleur type `int` levait une TypeError (erreur 500 au lieu d'une page 404).
 * 18 chiffres restent sous PHP_INT_MAX (19 chiffres) et bien au-dessus de tout identifiant reel.
 */
final class RouteId
{
    public const PATTERN = '[0-9]{1,18}';
}
