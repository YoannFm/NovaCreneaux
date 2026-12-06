<?php

namespace App\Plugins;

use App\Services\Update\SignatureVerifier;
use App\Services\Update\UpdateException;
use Illuminate\Support\Facades\Http;

/**
 * Archive d'une extension du catalogue : telechargement depuis la release, taille annoncee par l'index signe, puis
 * signature verifiee. Partagee par l'installation (PluginInstaller) et la page d'une extension (PluginShowcase).
 */
class PluginArchive
{
    public const MAX_BYTES = 20 * 1024 * 1024;

    public function __construct(private Catalog $catalog, private SignatureVerifier $signature) {}

    /** @param array $entry entree du catalogue (voir Catalog::get) */
    public function download(array $entry, string $zipPath): void
    {
        if (! $this->catalog->signingConfigured()) {
            throw new PluginException("La clé de signature des extensions n'est pas configurée.");
        }
        if ($entry['size'] > self::MAX_BYTES) {
            throw new PluginException("Taille d'archive refusée.");
        }
        try {
            Http::connectTimeout(5)->timeout(120)->withOptions(['sink' => $zipPath])->get($entry['archive_url'])->throw();
            $signature = Http::connectTimeout(5)->timeout(20)->get($entry['signature_url'])->throw()->body();
        } catch (\Throwable $e) {
            throw new PluginException('Téléchargement impossible : ' . $e->getMessage());
        }
        if (filesize($zipPath) !== $entry['size']) {
            throw new PluginException("L'archive téléchargée est incomplète.");
        }
        try {
            $this->signature->verify($zipPath, mb_substr($signature, 0, 1024), config('nova.plugins.public_key'));
        } catch (UpdateException $e) {
            throw new PluginException($e->getMessage());
        }
    }
}
