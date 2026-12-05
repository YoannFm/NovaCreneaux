<?php

namespace App\Documents;

use Illuminate\Http\UploadedFile;

/**
 * Images des modeles (fond d'une page, bloc Image d'un e-mail, d'un PDF ou d'une page). Les fichiers sont gardes dans
 * storage (config nova.documents.images_directory) sous un nom aleatoire img_<16 hex>.<extension>, et servis par la
 * route document.image : une adresse qui ne se devine pas, utilisable dans un e-mail ou une page publique. Seul un nom
 * au format attendu est lu : aucun chemin venu d'un modele n'est suivi.
 *
 * L'adresse est le nom sans son extension (`/images/img_<16 hex>`) : un serveur web qui sert lui-meme les adresses en
 * .png ou .jpg (fichiers statiques) repondait 404 sans passer par le site. Le nom complet reste accepte (adresses des
 * e-mails envoyes avant 1.10.3).
 */
final class DocumentImages
{
    public const EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
    public const NAME = '/^img_[a-f0-9]{16}\.(jpg|jpeg|png|gif|webp)$/';
    /** Adresse d'une image dans une route : son nom, avec ou sans extension */
    public const ADDRESS = 'img_[a-f0-9]{16}(\.(jpg|jpeg|png|gif|webp))?';
    public const MAX_KILOBYTES = 5120;
    public const MAX_IMAGES = 200;
    private const MIME = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp'];

    public function directory(): string
    {
        return config('nova.documents.images_directory');
    }

    /** @return list<string> noms des images, les plus recentes d'abord */
    public function all(): array
    {
        $files = glob($this->directory() . '/img_*') ?: [];
        usort($files, fn (string $a, string $b) => filemtime($b) <=> filemtime($a));

        return array_values(array_filter(array_map('basename', $files), fn (string $name) => preg_match(self::NAME, $name)));
    }

    public function path(string $name): ?string
    {
        if (! preg_match(self::NAME, $name)) {
            return null;
        }
        $path = $this->directory() . '/' . $name;

        return is_file($path) ? $path : null;
    }

    public function url(string $name): ?string
    {
        return $this->path($name) === null ? null : route('document.image', self::address($name));
    }

    /** Adresse d'une image : son nom sans extension. */
    public static function address(string $name): string
    {
        return pathinfo($name, PATHINFO_FILENAME);
    }

    /** Nom de l'image d'une adresse (avec ou sans extension), ou null si elle n'existe pas. */
    public function find(string $address): ?string
    {
        $names = str_contains($address, '.') ? [$address] : array_map(fn (string $extension) => "{$address}.{$extension}", self::EXTENSIONS);
        foreach ($names as $name) {
            if ($this->path($name) !== null) {
                return $name;
            }
        }

        return null;
    }

    /** Image integree (data:), pour un PDF : dompdf ne lit aucune ressource distante. */
    public function dataUri(string $name): ?string
    {
        $path = $this->path($name);

        return $path === null ? null : 'data:' . self::MIME[pathinfo($path, PATHINFO_EXTENSION)] . ';base64,' . base64_encode((string) file_get_contents($path));
    }

    /** Enregistre une image ; $extension est deduite du contenu du fichier par l'appelant, jamais du nom envoye. */
    public function store(UploadedFile $file, string $extension): string
    {
        $name = $this->newName($extension);
        $file->move($this->directory(), $name);

        return $name;
    }

    /**
     * Enregistre une image recue en octets (import d'un modele). L'extension est deduite du contenu, jamais d'un nom.
     *
     * @return string|null nom de l'image, ou null si ce n'est pas une image acceptee
     */
    public function storeContents(string $bytes): ?string
    {
        $extension = array_search((string) (new \finfo(FILEINFO_MIME_TYPE))->buffer($bytes), self::MIME, true);
        if ($extension === false || @getimagesizefromstring($bytes) === false) {
            return null;
        }
        $name = $this->newName($extension);
        file_put_contents($this->directory() . '/' . $name, $bytes);

        return $name;
    }

    /** Nom aleatoire d'une nouvelle image (le dossier est cree au besoin). */
    private function newName(string $extension): string
    {
        if (! is_dir($this->directory())) {
            mkdir($this->directory(), 0755, true);
        }

        return 'img_' . bin2hex(random_bytes(8)) . '.' . $extension;
    }

    public function delete(string $name): bool
    {
        $path = $this->path($name);

        return $path !== null && @unlink($path);
    }
}
