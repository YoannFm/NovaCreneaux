<?php

namespace App\Http\Controllers;

use App\Documents\DocumentImages;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Sert une image des modeles (fond de page, bloc Image). Le nom ne change jamais pour un fichier : cache d'un an. */
class DocumentImageController extends Controller
{
    public function __invoke(string $name, DocumentImages $images): BinaryFileResponse
    {
        $path = $images->path($name);
        abort_if($path === null, 404);

        return response()->file($path, ['Cache-Control' => 'public, max-age=31536000, immutable', 'X-Content-Type-Options' => 'nosniff']);
    }
}
