<?php

namespace NovaPlugin\Hooks;

use App\Documents\DocumentData;
use App\Mail\DocumentMail;

/** E-mail d'une extension construit avec son modele (document `hooks.resume`). */
class SummaryMail extends DocumentMail
{
    public function __construct(public string $resource) {}

    protected function documentKey(): string
    {
        return 'hooks.resume';
    }

    protected function documentData(): DocumentData
    {
        return new DocumentData(['ressource' => $this->resource]);
    }
}
