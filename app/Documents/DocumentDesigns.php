<?php

namespace App\Documents;

use App\Models\DocumentDesign;
use App\Services\ActivityLogger;
use Illuminate\Support\Facades\Log;

/**
 * Modele en vigueur de chaque document : le modele personnalise s'il existe, sinon celui d'origine. Une base
 * illisible (mise a jour en cours, table absente) donne le modele d'origine : un e-mail part toujours.
 */
final class DocumentDesigns
{
    public function __construct(private DocumentTypes $types) {}

    public function design(DocumentType $type): array
    {
        // Un modele enregistre est renormalise : un reglage ajoute depuis prend sa valeur par defaut
        $stored = $this->stored($type->key);

        return $stored === null ? $type->defaultDesign() : Design::normalize($stored, $type);
    }

    public function isCustomized(DocumentType $type): bool
    {
        return $this->stored($type->key) !== null;
    }

    /** @return array le modele enregistre, normalise */
    public function save(DocumentType $type, mixed $raw): array
    {
        $design = $this->store($type, $raw);
        ActivityLogger::log('Modèle modifié', $type->label . ' (' . $type->group . ')');

        return $design;
    }

    /** Donne un meme style (fond, police, couleurs...) a tous les documents d'un genre ; leurs blocs ne changent pas. */
    public function applyStyleToAll(string $kind, mixed $style): int
    {
        $count = 0;
        foreach ($this->types->ofKind($kind) as $type) {
            $this->store($type, ['style' => $style] + $this->design($type));
            $count++;
        }
        ActivityLogger::log('Style appliqué à tous les modèles', $kind === DocumentType::MAIL ? "{$count} e-mails" : "{$count} PDF");

        return $count;
    }

    public function reset(DocumentType $type): void
    {
        if (DocumentDesign::whereKey($type->key)->delete() > 0) {
            ActivityLogger::log('Modèle remis à l\'origine', $type->label . ' (' . $type->group . ')');
        }
    }

    private function store(DocumentType $type, mixed $raw): array
    {
        $design = Design::normalize($raw, $type);
        DocumentDesign::updateOrCreate(['type' => $type->key], ['design' => $design, 'updated_by' => auth()->id()]);

        return $design;
    }

    private function stored(string $key): ?array
    {
        try {
            return DocumentDesign::find($key)?->design;
        } catch (\Throwable $e) {
            Log::warning('Modèle de document illisible, modèle d\'origine utilisé', ['type' => $key, 'error' => $e->getMessage()]);

            return null;
        }
    }
}
