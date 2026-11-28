<?php

namespace App\Mail;

use App\Documents\DocumentData;

/** Lien pour confirmer son adresse e-mail (Parametres > Securite : confirmation exigee). */
class EmailVerificationLink extends DocumentMail
{
    public function __construct(public string $name, public string $url, public int $expiresInMinutes) {}

    protected function documentKey(): string
    {
        return 'mail.email_verification';
    }

    protected function documentData(): DocumentData
    {
        return new DocumentData(['nom' => $this->name, 'lien' => $this->url, 'validite' => (string) $this->expiresInMinutes]);
    }
}
