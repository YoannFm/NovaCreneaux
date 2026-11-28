<?php

namespace App\Mail;

use App\Documents\DocumentData;

/** Lien pour choisir un nouveau mot de passe (page "Mot de passe oublie" et action groupee de l'administration). */
class PasswordResetLink extends DocumentMail
{
    public function __construct(public string $name, public string $url, public int $expiresInMinutes) {}

    protected function documentKey(): string
    {
        return 'mail.password_reset';
    }

    protected function documentData(): DocumentData
    {
        return new DocumentData(['nom' => $this->name, 'lien' => $this->url, 'validite' => (string) $this->expiresInMinutes]);
    }
}
