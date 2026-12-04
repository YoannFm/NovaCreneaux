<?php

namespace App\Documents;

/**
 * Export et import d'un modele (e-mail, PDF ou page), un a la fois, depuis son editeur. Le fichier JSON porte le modele
 * et les images qu'il utilise (integrees en base64) : il se rapporte sur un autre site, ou sur un autre document du meme
 * genre. L'import ne fait que preparer le modele (normalise par Design, comme tout ce qui entre dans l'editeur) ;
 * l'administrateur le verifie puis l'enregistre. Les images du fichier sont ajoutees a la bibliotheque sous un nom neuf,
 * apres verification de leur contenu ; une image deja presente (meme contenu) est reprise telle quelle.
 */
final class DocumentTransfer
{
    public const FORMAT = 'novacreneaux-modele';
    public const VERSION = 1;
    /** Taille maximale du fichier importe : le modele (400 Ko) et quelques images */
    public const MAX_FILE_KILOBYTES = 30_720;

    /** Genre de document, pour les messages : « le modèle d'un e-mail », « ne s'importe que dans un e-mail » */
    private const KINDS = [DocumentType::MAIL => 'un e-mail', DocumentType::PDF => 'un PDF', DocumentType::PAGE => 'une page'];

    public function __construct(private DocumentImages $images) {}

    /** @return array<string, mixed> contenu du fichier d'export */
    public function export(DocumentType $type, array $design): array
    {
        $images = [];
        foreach ($this->imageNames($design) as $name) {
            $path = $this->images->path($name);
            if ($path !== null) {
                $images[$name] = base64_encode((string) file_get_contents($path));
            }
        }

        return [
            'format' => self::FORMAT,
            'version' => self::VERSION,
            'document' => $type->key,
            'kind' => $type->kind,
            'label' => $type->label,
            'nova_version' => (string) config('nova.version'),
            'design' => $design,
            'images' => $images,
        ];
    }

    /**
     * @return array{design: array, message: string} modele pret pour l'editeur (pas enregistre)
     * @throws DocumentTransferException fichier refuse, avec la raison a montrer
     */
    public function import(DocumentType $type, string $json): array
    {
        $file = json_decode($json, true);
        if (! is_array($file) || ($file['format'] ?? null) !== self::FORMAT || ! is_array($file['design'] ?? null)) {
            throw new DocumentTransferException('Ce fichier n\'est pas un modèle exporté par NovaCreneaux.');
        }
        if (($file['version'] ?? null) !== self::VERSION) {
            throw new DocumentTransferException('Ce modèle vient d\'une version plus récente de NovaCreneaux : mettez d\'abord le site à jour.');
        }
        $kind = $file['kind'] ?? null;
        if ($kind !== $type->kind) {
            $what = self::KINDS[$kind] ?? 'un autre document';
            throw new DocumentTransferException("Ce fichier est le modèle d'{$what} : il ne s'importe que dans " . self::KINDS[$type->kind] . '.');
        }

        $renamed = $this->storeImages(is_array($file['images'] ?? null) ? $file['images'] : []);
        $design = Design::normalize($this->rename($file['design'], $renamed), $type);
        $from = is_string($file['label'] ?? null) ? mb_substr($file['label'], 0, 100) : '';
        $message = ($file['document'] ?? null) === $type->key || $from === ''
            ? 'Modèle importé : vérifiez-le, puis enregistrez.'
            : "Modèle de « {$from} » importé : les informations propres à ce document ont été retirées s'il y en avait. Vérifiez-le, puis enregistrez.";

        return ['design' => $design, 'message' => $message];
    }

    /**
     * Ajoute les images du fichier a la bibliotheque.
     *
     * @param  array<mixed>  $images  nom dans le fichier => contenu en base64
     * @return array<string, string> nom dans le fichier => nom dans ce site
     */
    private function storeImages(array $images): array
    {
        $existing = [];
        foreach ($this->images->all() as $name) {
            $existing[sha1_file((string) $this->images->path($name))] = $name;
        }
        $renamed = [];
        foreach ($images as $name => $encoded) {
            if (! is_string($name) || ! preg_match(DocumentImages::NAME, $name) || ! is_string($encoded)) {
                continue;
            }
            $bytes = base64_decode($encoded, true);
            if ($bytes === false || strlen($bytes) > DocumentImages::MAX_KILOBYTES * 1024) {
                throw new DocumentTransferException('Une image du modèle est illisible ou trop lourde (5 Mo au plus).');
            }
            if (isset($existing[sha1($bytes)])) {
                $renamed[$name] = $existing[sha1($bytes)];

                continue;
            }
            if (count($this->images->all()) >= DocumentImages::MAX_IMAGES) {
                throw new DocumentTransferException('Trop d\'images enregistrées pour ajouter celles du modèle : supprimez-en d\'abord.');
            }
            $stored = $this->images->storeContents($bytes);
            if ($stored === null) {
                throw new DocumentTransferException('Une image du modèle n\'est pas une image acceptée (JPG, PNG, GIF ou WebP).');
            }
            $renamed[$name] = $existing[sha1($bytes)] = $stored;
        }

        return $renamed;
    }

    /** @return list<string> noms d'images cites par le modele (bloc Image, fond d'une page) */
    private function imageNames(array $design): array
    {
        $names = [];
        array_walk_recursive($design, function (mixed $value) use (&$names) {
            if (is_string($value) && preg_match(DocumentImages::NAME, $value)) {
                $names[$value] = true;
            }
        });

        return array_keys($names);
    }

    /** Remplace les noms d'images du fichier par ceux de ce site (une image citee mais absente du fichier ne s'affiche pas). */
    private function rename(array $design, array $renamed): array
    {
        array_walk_recursive($design, function (mixed &$value) use ($renamed) {
            if (is_string($value) && isset($renamed[$value])) {
                $value = $renamed[$value];
            }
        });

        return $design;
    }
}
