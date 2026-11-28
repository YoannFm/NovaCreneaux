<?php

namespace App\Documents;

/** Registre des documents personnalisables : ceux du site, puis ceux des extensions chargees. */
final class DocumentTypes
{
    /** @var array<string, DocumentType> */
    private array $types = [];

    /** Une cle deja prise est refusee : une extension nommee `mail` ne remplace pas un e-mail du site. */
    public function register(DocumentType $type): void
    {
        if (isset($this->types[$type->key])) {
            throw new \LogicException("Le document {$type->key} existe déjà.");
        }
        $this->types[$type->key] = $type;
    }

    public function get(string $key): ?DocumentType
    {
        return $this->types[$key] ?? null;
    }

    public function find(string $key): DocumentType
    {
        return $this->types[$key] ?? throw new \InvalidArgumentException("Document inconnu : {$key}");
    }

    /** @return list<DocumentType> */
    public function ofKind(string $kind): array
    {
        return array_values(array_filter($this->types, fn (DocumentType $type) => $type->kind === $kind));
    }

    /** @return array<string, list<DocumentType>> groupe => documents, dans l'ordre d'enregistrement */
    public function grouped(): array
    {
        $groups = [];
        foreach ($this->types as $type) {
            $groups[$type->group][] = $type;
        }

        return $groups;
    }
}
