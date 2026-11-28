<?php

namespace App\Mail;

use App\Documents\DocumentData;
use App\Services\OtpService;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;

class MfaOtpMail extends DocumentMail
{
    use Queueable, SerializesModels;

    public function __construct(
        public readonly string $code,
        public readonly string $type = 'email',
    ) {}

    protected function documentKey(): string
    {
        return 'mail.mfa_code';
    }

    protected function documentData(): DocumentData
    {
        return new DocumentData(['code' => $this->code, 'validite' => (string) OtpService::EXPIRY_MINUTES]);
    }
}
