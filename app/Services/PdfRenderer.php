<?php

namespace App\Services;

use Dompdf\Dompdf;
use Dompdf\Options;
use Symfony\Component\HttpFoundation\Response;

/**
 * Transforme une vue Blade ou une page HTML (modele de document) en fichier PDF. Seul endroit qui configure dompdf :
 * aucune ressource distante (images, polices, feuilles de style) ni PHP dans le document, le HTML doit tout contenir
 * (styles en ligne, images en data:). Media « print » : les styles `@media screen` (apercu a l'ecran) sont ignores.
 */
class PdfRenderer
{
    public function render(string $view, array $data = [], string $orientation = 'portrait'): string
    {
        return $this->renderHtml(view($view, $data)->render(), 'A4', $orientation);
    }

    /** Memoire laissee a dompdf : environ 180 Mo pour un tableau de 1000 lignes. */
    public const MEMORY_LIMIT_MB = 512;

    public function renderHtml(string $html, string $paper = 'A4', string $orientation = 'portrait'): string
    {
        $this->raiseLimits();
        $options = new Options();
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setDefaultFont('DejaVu Sans'); // accents et symboles
        $options->setDefaultMediaType('print');
        $options->setChroot(resource_path('views'));
        // Cache des mesures de polices hors de vendor (remplace par les mises a jour, pas forcement accessible en ecriture)
        $options->setFontCache($this->cacheDirectory());

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper($paper, $orientation);
        $dompdf->render();

        return (string) $dompdf->output();
    }

    public function download(string $view, array $data, string $filename, string $orientation = 'portrait'): Response
    {
        return self::response($this->render($view, $data, $orientation), $filename);
    }

    /** Reponse HTTP d'un PDF : telecharge, ou affiche dans le navigateur ($inline). */
    public static function response(string $pdf, string $filename, bool $inline = false): Response
    {
        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($inline ? 'inline' : 'attachment') . '; filename="' . $filename . '"',
        ]);
    }

    /** Un long document depasse vite la memoire et la duree par defaut de PHP : on les releve, sans jamais les baisser. */
    private function raiseLimits(): void
    {
        $current = ini_get('memory_limit');
        if ($current !== '-1' && $this->megabytes((string) $current) < self::MEMORY_LIMIT_MB) {
            @ini_set('memory_limit', self::MEMORY_LIMIT_MB . 'M');
        }
        @set_time_limit(120);
    }

    private function megabytes(string $value): int
    {
        $number = (int) $value;

        return match (strtolower(substr(trim($value), -1))) {
            'g' => $number * 1024,
            'm' => $number,
            'k' => intdiv($number, 1024),
            default => intdiv($number, 1048576),
        };
    }

    private function cacheDirectory(): string
    {
        $directory = storage_path('framework/cache/dompdf');
        if (!is_dir($directory)) {
            mkdir($directory, 0775, true);
        }

        return $directory;
    }
}
