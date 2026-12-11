<?php

namespace App\Services\Social;

/**
 * Ce que le fournisseur externe dit de la personne : son identifiant stable chez lui (cle de rattachement durable),
 * son adresse e-mail et si le fournisseur l'a verifiee, et son nom.
 */
final class SocialIdentity
{
    public function __construct(
        public readonly string $provider,
        public readonly string $id,
        public readonly string $email,
        public readonly bool $emailVerified,
        public readonly ?string $name = null,
    ) {}
}
