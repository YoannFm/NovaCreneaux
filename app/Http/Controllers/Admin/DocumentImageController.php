<?php

namespace App\Http\Controllers\Admin;

use App\Documents\DocumentImages;
use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/** Images des modeles, depuis l'editeur (administrateurs) : liste, envoi, suppression. */
class DocumentImageController extends Controller
{
    public function __construct(private DocumentImages $images) {}

    public function index(): JsonResponse
    {
        return response()->json(['images' => $this->list()]);
    }

    public function store(Request $request): JsonResponse
    {
        // Reponse JSON pour l'editeur (le site ne repond en JSON a une erreur de validation que pour l'API)
        $validator = Validator::make($request->all(), ['image' => 'required|image|mimes:' . implode(',', DocumentImages::EXTENSIONS) . '|max:' . DocumentImages::MAX_KILOBYTES]);
        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }
        if (count($this->images->all()) >= DocumentImages::MAX_IMAGES) {
            return response()->json(['message' => 'Trop d\'images enregistrées : supprimez-en d\'abord.'], 422);
        }
        $file = $request->file('image');
        // L'extension vient du contenu du fichier, jamais du nom envoye : un « photo.php » valide comme image resterait un script
        $extension = $file->guessExtension();
        if (! in_array($extension, DocumentImages::EXTENSIONS, true)) {
            return response()->json(['message' => 'Ce fichier n\'est pas une image acceptée (JPG, PNG, GIF ou WebP).'], 422);
        }
        $name = $this->images->store($file, $extension);
        ActivityLogger::log('Image de modèle ajoutée', $name);

        return response()->json(['name' => $name, 'images' => $this->list()]);
    }

    public function destroy(string $address): JsonResponse
    {
        $name = $this->images->find($address);
        abort_unless($name !== null && $this->images->delete($name), 404);
        ActivityLogger::log('Image de modèle supprimée', $name);

        return response()->json(['images' => $this->list()]);
    }

    /** @return list<array{name: string, url: string, address: string}> */
    private function list(): array
    {
        return array_map(fn (string $name) => ['name' => $name, 'url' => $this->images->url($name), 'address' => DocumentImages::address($name)], $this->images->all());
    }
}
