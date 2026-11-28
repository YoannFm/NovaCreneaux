<?php

namespace App\Mail;

use App\Documents\DocumentData;
use App\Documents\DocumentDesigns;
use App\Documents\DocumentRenderer;
use App\Documents\DocumentTypes;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * E-mail construit avec le modele de son document (Admin > Modeles) : objet et contenu viennent du modele en vigueur,
 * les variables et les donnees de documentData(). Les extensions s'en servent aussi pour leurs e-mails.
 */
abstract class DocumentMail extends Mailable
{
    /** Cle du document (`mail.reservation_confirmed`). */
    abstract protected function documentKey(): string;

    abstract protected function documentData(): DocumentData;

    public function envelope(): Envelope
    {
        [, $design] = $this->document();

        return new Envelope(subject: app(DocumentRenderer::class)->subject($design, $this->documentData()));
    }

    public function content(): Content
    {
        [$type, $design] = $this->document();

        return new Content(htmlString: app(DocumentRenderer::class)->render($type, $design, $this->documentData()));
    }

    private function document(): array
    {
        $type = app(DocumentTypes::class)->find($this->documentKey());

        return [$type, app(DocumentDesigns::class)->design($type)];
    }
}
