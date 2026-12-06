<?php
namespace App\Services\Update;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

/** Lit la derniere release publiee sur GitHub, et les notes de la version installee. Ne transmet rien d'autre que la requete elle-meme (aucune information sur le site). */
class ReleaseClient {
    private const CACHE_KEY = 'update_check';
    /** Derniere release lue avec succes, gardee jusqu'au controle suivant (menu et tableau de bord, sans requete). */
    private const LATEST_KEY = 'update_latest';
    /** Notes d'une version (suivi du numero), pour la page Mise a jour. */
    private const NOTES_KEY = 'update_notes_';

    /**
     * @return array{release: ?array, error: ?string, checked_at: string}
     * release : version, tag, changelog, published_at, zip {name, url, size}, signature {name, url}, signature_mldsa {name, url} ou null
     */
    public function check(bool $force = false): array {
        if ($force) {
            Cache::forget(self::CACHE_KEY);
        }

        $cached = Cache::get(self::CACHE_KEY);
        if ($cached !== null) {
            return $cached;
        }

        $result = $this->fetch();
        // Un echec est memorise moins longtemps qu'un succes, et ne fait pas oublier la derniere release connue
        Cache::put(self::CACHE_KEY, $result, $result['error'] ? now()->addMinutes(5) : now()->addMinutes(15));
        if ($result['error'] === null) {
            Cache::forever(self::LATEST_KEY, $result['release']);
        }

        return $result;
    }

    /** Derniere release connue, d'apres le dernier controle reussi (sans requete reseau). */
    public function latestKnown(): ?array {
        return Cache::get(self::LATEST_KEY);
    }

    /**
     * Notes de la release d'une version (celle qui est installee) : gardees sans limite une fois lues, une absence ou un echec
     * est retente une heure plus tard.
     * @return ?array{changelog: string, published_at: ?string, url: string}
     */
    public function notes(string $version): ?array {
        if (!preg_match('/^\d+\.\d+\.\d+$/', $version)) {
            return null;
        }
        $key = self::NOTES_KEY . $version;
        $cached = Cache::get($key);
        if ($cached !== null) {
            return $cached ?: null;
        }

        $notes = $this->fetchNotes($version);
        Cache::put($key, $notes ?? [], $notes === null ? now()->addHour() : null);

        return $notes;
    }

    private function fetchNotes(string $version): ?array {
        try {
            $response = $this->api("releases/tags/v{$version}");
        } catch (\Throwable) {
            return null;
        }
        if (!$response->successful()) {
            return null;
        }
        $data = $response->json() ?? [];

        return [
            'changelog' => mb_substr((string) ($data['body'] ?? ''), 0, 20000),
            'published_at' => $data['published_at'] ?? null,
            'url' => 'https://github.com/' . config('nova.repo') . "/releases/tag/v{$version}",
        ];
    }

    /** Requete a l'API de GitHub sur le depot du site ($path : apres /repos/{depot}/). */
    private function api(string $path): Response {
        return Http::withHeaders([
            'Accept' => 'application/vnd.github+json',
            'User-Agent' => 'NovaCreneaux-updater',
            'X-GitHub-Api-Version' => '2022-11-28',
        ])->connectTimeout(3)->timeout(8)->get('https://api.github.com/repos/' . config('nova.repo') . "/{$path}");
    }

    private function fetch(): array {
        $repo = config('nova.repo');
        $result = ['release' => null, 'error' => null, 'checked_at' => now()->toIso8601String()];

        try {
            $response = $this->api('releases/latest');
        } catch (\Throwable $e) {
            return ['error' => 'Impossible de joindre GitHub : ' . $e->getMessage()] + $result;
        }

        if ($response->status() === 404) {
            return $result; // aucune release publiee : rien a installer
        }
        if (!$response->successful()) {
            return ['error' => 'GitHub a répondu avec le code ' . $response->status() . '.'] + $result;
        }

        try {
            $result['release'] = $this->parse($response->json() ?? [], $repo);
        } catch (UpdateException $e) {
            $result['error'] = $e->getMessage();
        }

        return $result;
    }

    private function parse(array $data, string $repo): ?array {
        if (!preg_match('/^v?(\d+\.\d+\.\d+)$/', (string) ($data['tag_name'] ?? ''), $match)) {
            return null; // etiquette qui n'est pas un numero de version
        }
        [$tag, $version] = [$data['tag_name'], $match[1]];
        $assets = collect($data['assets'] ?? []);
        $prefix = "https://github.com/{$repo}/releases/download/{$tag}/";

        $find = function (string $name) use ($assets, $prefix) {
            $asset = $assets->firstWhere('name', $name);
            // L'adresse doit rester dans les fichiers de cette release : une adresse ailleurs est ignoree
            return $asset && str_starts_with((string) ($asset['browser_download_url'] ?? ''), $prefix) ? $asset : null;
        };
        $zip = $find("novacreneaux-{$version}.zip");
        $signature = $find("novacreneaux-{$version}.zip.sig");
        if (!$zip || !$signature) {
            throw new UpdateException("La release {$tag} ne contient pas l'archive signée attendue (novacreneaux-{$version}.zip et .zip.sig).");
        }
        // Seconde signature (MlDsaSignature) : UpdateManager ne l'exige que si sa cle publique est configuree
        $postQuantum = $find("novacreneaux-{$version}.zip" . MlDsaSignature::EXTENSION);

        return [
            'version' => $version,
            'tag' => $tag,
            'changelog' => mb_substr((string) ($data['body'] ?? ''), 0, 20000),
            'published_at' => $data['published_at'] ?? null,
            'zip' => ['name' => $zip['name'], 'url' => $zip['browser_download_url'], 'size' => (int) ($zip['size'] ?? 0)],
            'signature' => ['name' => $signature['name'], 'url' => $signature['browser_download_url']],
            'signature_mldsa' => $postQuantum ? ['name' => $postQuantum['name'], 'url' => $postQuantum['browser_download_url']] : null,
        ];
    }
}
