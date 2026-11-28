<?php

namespace App\Mail;

use App\Documents\DocumentData;

/** Envoye a l'ancienne adresse quand l'adresse du compte change : son titulaire peut reagir si ce n'est pas lui. */
class EmailChanged extends DocumentMail
{
    public function __construct(public string $name, public string $newEmail) {}

    protected function documentKey(): string
    {
        return 'mail.email_changed';
    }

    protected function documentData(): DocumentData
    {
        return new DocumentData(['nom' => $this->name, 'nouvelle_adresse' => $this->newEmail]);
    }
}
