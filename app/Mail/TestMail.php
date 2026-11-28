<?php

namespace App\Mail;

use App\Documents\DocumentData;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;

class TestMail extends DocumentMail
{
    use Queueable, SerializesModels;

    protected function documentKey(): string
    {
        return 'mail.test';
    }

    protected function documentData(): DocumentData
    {
        return new DocumentData();
    }
}
