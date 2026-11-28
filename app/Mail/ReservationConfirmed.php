<?php

namespace App\Mail;

use App\Documents\DocumentData;
use App\Documents\SiteDocuments;
use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;

class ReservationConfirmed extends DocumentMail
{
    use Queueable, SerializesModels;

    public function __construct(public Reservation $reservation) {}

    protected function documentKey(): string
    {
        return 'mail.reservation_confirmed';
    }

    protected function documentData(): DocumentData
    {
        return SiteDocuments::reservationData($this->reservation);
    }
}
