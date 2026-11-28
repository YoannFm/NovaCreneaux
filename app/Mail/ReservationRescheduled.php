<?php

namespace App\Mail;

use App\Documents\DocumentData;
use App\Documents\SiteDocuments;
use App\Models\Reservation;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;

/** L'horaire du creneau d'une reservation a venir a change ; $previous : ancien horaire ("08:00 - 09:00"). */
class ReservationRescheduled extends DocumentMail
{
    use Queueable, SerializesModels;

    public function __construct(public Reservation $reservation, public string $previous) {}

    protected function documentKey(): string
    {
        return 'mail.reservation_rescheduled';
    }

    protected function documentData(): DocumentData
    {
        return SiteDocuments::reservationData($this->reservation, ['ancien_horaire' => $this->previous]);
    }
}
