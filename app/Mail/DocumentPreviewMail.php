<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** E-mail d'essai de l'editeur de modeles : le modele en cours (pas encore enregistre) avec les donnees d'exemple. */
class DocumentPreviewMail extends Mailable
{
    public function __construct(public string $documentSubject, public string $documentHtml) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: '[Essai] ' . $this->documentSubject);
    }

    public function content(): Content
    {
        return new Content(htmlString: $this->documentHtml);
    }
}
