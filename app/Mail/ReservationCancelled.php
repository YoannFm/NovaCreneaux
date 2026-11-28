<?php

namespace App\Mail;

use App\Documents\DocumentData;
use App\Documents\SiteDocuments;
use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;

class ReservationCancelled extends DocumentMail
{
    use Queueable, SerializesModels;

    public function __construct(public Reservation $reservation, public bool $byAdmin = false, public ?string $reason = null) {}

    protected function documentKey(): string
    {
        return 'mail.reservation_cancelled';
    }

    protected function documentData(): DocumentData
    {
        return SiteDocuments::reservationData($this->reservation, [
            'annulee_par' => $this->byAdmin ? ' par un administrateur' : '',
            'motif' => $this->reason,
        ]);
    }
}
