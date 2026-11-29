<?php

namespace App\Documents;

/** Registre des documents personnalisables : ceux du site, puis ceux des extensions chargees. */
final class DocumentTypes
{
    /** @var array<string, DocumentType> */
    private array $types = [];
    /** @var array<string, true> cles des documents du site, qu'aucune extension ne remplace */
    private array $site = [];

    /**
     * Un document du site ($site) n'est jamais remplace : une extension nommee `mail` ne prend pas un e-mail du
     * site. Une extension peut redeclarer les siens (extensions rechargees dans la meme requete, a l'activation).
     */
    public function register(DocumentType $type, bool $site = true): void
    {
        if (isset($this->site[$type->key]) || ($site && isset($this->types[$type->key]))) {
            throw new \LogicException("Le document {$type->key} existe déjà.");
        }
        $this->types[$type->key] = $type;
        if ($site) {
            $this->site[$type->key] = true;
        }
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
