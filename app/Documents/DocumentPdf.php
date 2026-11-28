<?php

namespace App\Documents;

use App\Services\PdfRenderer;
use Symfony\Component\HttpFoundation\Response;

/**
 * PDF construit avec le modele de son document (Admin > Modeles) : le site et les extensions donnent la cle du
 * document et ses donnees, le modele en vigueur fait la mise en page.
 */
final class DocumentPdf
{
    public function __construct(private DocumentTypes $types, private DocumentDesigns $designs, private DocumentRenderer $renderer, private PdfRenderer $pdf) {}

    public function render(string $key, DocumentData $data): string
    {
        $type = $this->types->find($key);

        return $this->fromDesign($type, $this->designs->design($type), $data);
    }

    /** PDF d'un modele donne (apercu de l'editeur avant enregistrement). */
    public function fromDesign(DocumentType $type, array $design, DocumentData $data): string
    {
        return $this->pdf->renderHtml($this->renderer->render($type, $design, $data), $design['style']['paper'], $design['style']['orientation']);
    }

    public function download(string $key, DocumentData $data, string $filename): Response
    {
        return PdfRenderer::response($this->render($key, $data), $filename);
    }
}
