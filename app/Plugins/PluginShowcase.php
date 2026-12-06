<?php

namespace App\Plugins;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\Cache;
use ZipArchive;

/**
 * Contenu de la page d'une extension (Admin > Extensions > nom) : presentation, images du carrousel et notes de version,
 * fournis par l'extension dans son dossier `docs/` (PRESENTATION, CHANGELOG, IMAGES).
 *
 * Source : le dossier de l'extension installee, ou, si le catalogue en a une version plus recente (ou si elle n'est pas
 * installee), un apercu tire de son archive signee : telechargee par le site, verifiee, puis seuls les fichiers de
 * `docs/` sont extraits dans storage/app/plugins-preview. Le navigateur ne charge donc rien depuis un autre serveur.
 */
class PluginShowcase
{
    public const PRESENTATION = 'docs/presentation.md';
    public const CHANGELOG = 'docs/changelog.json';
    public const IMAGES = 'docs/images';
    public const MAX_IMAGES = 8;
    public const MAX_IMAGE_BYTES = 3 * 1024 * 1024;
    public const IMAGE_NAME_PATTERN = '/^[A-Za-z0-9][A-Za-z0-9._-]{0,80}$/';
    public const IMAGE_TYPES = ['image/png', 'image/jpeg', 'image/webp', 'image/gif'];
    private const MAX_TEXT_BYTES = 200 * 1024;
    private const MAX_VERSIONS = 50;
    private const FAILURE_MINUTES = 10;

    public function __construct(
        private PluginManager $plugins,
        private Catalog $catalog,
        private PluginArchive $archive,
        private Filesystem $files,
    ) {}

    /**
     * @return array{presentation: ?string, changelog: list<array{version: string, title: string, notes: string}>,
     *               images: int, from_catalog: bool, error: ?string} presentation et notes en Markdown
     */
    public function describe(string $id): array
    {
        ['dir' => $dir, 'from_catalog' => $fromCatalog, 'error' => $error] = $this->source($id);

        return [
            'presentation' => $dir ? $this->text("{$dir}/" . self::PRESENTATION) : null,
            'changelog' => $dir ? $this->changelog("{$dir}/" . self::CHANGELOG) : [],
            'images' => $dir ? count($this->images($dir)) : 0,
            'from_catalog' => $fromCatalog,
            'error' => $error,
        ];
    }

    /** Image n° $number (a partir de 1) du carrousel. @return ?array{path: string, mime: string} */
    public function image(string $id, int $number): ?array
    {
        $dir = $this->source($id)['dir'];
        $path = $dir ? ($this->images($dir)[$number - 1] ?? null) : null;

        return $path ? ['path' => $path, 'mime' => $this->files->mimeType($path)] : null;
    }

    /** @return array{dir: ?string, from_catalog: bool, error: ?string} */
    private function source(string $id): array
    {
        $installed = $this->plugins->find($id);
        $entry = $this->catalog->get()['plugins'][$id] ?? null;
        $newer = $entry && ($installed?->version() === null || version_compare($entry['version'], $installed->version(), '>'));
        if (! $newer) {
            return ['dir' => $installed?->path, 'from_catalog' => false, 'error' => null];
        }

        try {
            return ['dir' => $this->preview($entry), 'from_catalog' => true, 'error' => null];
        } catch (PluginException $e) {
            return ['dir' => $installed?->path, 'from_catalog' => false, 'error' => $e->getMessage()];
        }
    }

    /** Dossier d'apercu de la version du catalogue, prepare une fois par version. */
    private function preview(array $entry): string
    {
        $name = "{$entry['id']}-{$entry['version']}";
        $dir = $this->previewRoot() . "/{$name}";
        if (is_dir($dir)) {
            return $dir;
        }
        $failure = "plugin_preview_failed_{$name}";
        if ($message = Cache::get($failure)) {
            throw new PluginException($message);
        }

        $work = $this->previewRoot() . '/tmp-' . bin2hex(random_bytes(6));
        @mkdir($work, 0700, true);
        try {
            $this->archive->download($entry, "{$work}/archive.zip");
            $this->extractDocs("{$work}/archive.zip", "{$work}/docs-root");
            // Version precedente de cette extension seulement (« livres-1.0.0 », jamais « livres-plus-1.0.0 »)
            foreach (glob($this->previewRoot() . "/{$entry['id']}-*", GLOB_ONLYDIR) ?: [] as $old) {
                if (preg_match('/^' . preg_quote($entry['id'], '/') . '-\d+\.\d+\.\d+$/', basename($old))) {
                    $this->files->deleteDirectory($old);
                }
            }
            rename("{$work}/docs-root", $dir);
        } catch (PluginException $e) {
            Cache::put($failure, $e->getMessage(), now()->addMinutes(self::FAILURE_MINUTES));
            throw $e;
        } finally {
            $this->files->deleteDirectory($work);
        }

        return $dir;
    }

    /** N'extrait que la presentation, les notes et les images, sous un nom simple et une taille limitee. */
    private function extractDocs(string $zipPath, string $into): void
    {
        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            throw new PluginException("Impossible d'ouvrir l'archive.");
        }
        @mkdir("{$into}/" . self::IMAGES, 0700, true);
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            $isText = in_array($stat['name'], [self::PRESENTATION, self::CHANGELOG], true);
            $isImage = dirname($stat['name']) === self::IMAGES && preg_match(self::IMAGE_NAME_PATTERN, basename($stat['name'])) === 1;
            if (($isText && $stat['size'] <= self::MAX_TEXT_BYTES) || ($isImage && $stat['size'] <= self::MAX_IMAGE_BYTES)) {
                file_put_contents("{$into}/{$stat['name']}", (string) $zip->getFromIndex($i));
            }
        }
        $zip->close();
    }

    /** Images reconnues par leur contenu, par ordre de nom. @return list<string> chemins */
    private function images(string $dir): array
    {
        $paths = glob("{$dir}/" . self::IMAGES . '/*') ?: [];
        sort($paths);
        $valid = array_filter($paths, fn (string $path) => is_file($path) && ! is_link($path)
            && filesize($path) <= self::MAX_IMAGE_BYTES && in_array($this->files->mimeType($path), self::IMAGE_TYPES, true));

        return array_slice(array_values($valid), 0, self::MAX_IMAGES);
    }

    private function text(string $path): ?string
    {
        if (! is_file($path) || is_link($path) || filesize($path) > self::MAX_TEXT_BYTES) {
            return null;
        }
        $text = trim((string) file_get_contents($path));

        return $text !== '' && mb_check_encoding($text, 'UTF-8') ? $text : null;
    }

    /** Une entree mal formee est ignoree. Les plus recentes d'abord. */
    private function changelog(string $path): array
    {
        $entries = json_decode((string) $this->text($path), true);
        $valid = array_filter(is_array($entries) ? $entries : [], fn ($entry) => is_array($entry)
            && is_string($entry['version'] ?? null) && preg_match('/^\d+\.\d+\.\d+$/', $entry['version'])
            && is_string($entry['title'] ?? null) && is_string($entry['notes'] ?? null));
        $changelog = array_map(fn (array $entry) => [
            'version' => $entry['version'], 'title' => mb_substr($entry['title'], 0, 200), 'notes' => $entry['notes'],
        ], array_values($valid));
        usort($changelog, fn (array $a, array $b) => version_compare($b['version'], $a['version']));

        return array_slice($changelog, 0, self::MAX_VERSIONS);
    }

    private function previewRoot(): string
    {
        return storage_path('app/plugins-preview');
    }
}
