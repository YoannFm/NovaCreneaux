<?php

namespace App\Http\Controllers;

use App\Documents\DocumentImages;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Sert une image des modeles (fond de page, bloc Image). Le nom ne change jamais pour un fichier : cache d'un an. */
class DocumentImageController extends Controller
{
    public function __invoke(string $address, DocumentImages $images): BinaryFileResponse
    {
        $name = $images->find($address);
        abort_if($name === null, 404);

        return response()->file($images->path($name), ['Cache-Control' => 'public, max-age=31536000, immutable', 'X-Content-Type-Options' => 'nosniff']);
    }
}
