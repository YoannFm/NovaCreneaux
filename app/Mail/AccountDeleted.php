<?php

namespace App\Mail;

use App\Documents\DocumentData;

/** Prevenu l'ancien titulaire : le compte n'existe plus, donc le message recoit son nom, pas le compte. */
class AccountDeleted extends DocumentMail
{
    public function __construct(public string $name, public bool $byAdmin) {}

    protected function documentKey(): string
    {
        return 'mail.account_deleted';
    }

    protected function documentData(): DocumentData
    {
        return new DocumentData(['nom' => $this->name, 'par_administrateur' => $this->byAdmin ? 'oui' : '']);
    }
}
