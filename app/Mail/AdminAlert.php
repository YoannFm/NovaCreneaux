<?php

namespace App\Mail;

use App\Documents\DocumentData;

/** Panne signalee aux administrateurs (AdminAlerts) : ce qui ne va pas, le detail, et le lien vers Admin > Mise a jour. */
class AdminAlert extends DocumentMail
{
    public function __construct(public string $title, public string $detail) {}

    protected function documentKey(): string
    {
        return 'mail.admin_alert';
    }

    protected function documentData(): DocumentData
    {
        return new DocumentData(['probleme' => $this->title, 'detail' => $this->detail, 'lien' => route('admin.update.index')]);
    }
}
