<?php

namespace App\Documents;

/**
 * Un document personnalisable : un e-mail ou un PDF du site ou d'une extension. Decrit ses variables (texte),
 * ses donnees (listes de details et tableaux), son modele d'origine et des exemples pour l'apercu.
 */
final class DocumentType
{
    public const MAIL = 'mail';
    public const PDF = 'pdf';

    /**
     * @param  string  $key  identifiant (`mail.reservation_confirmed`, `presences.pdf` pour une extension)
     * @param  array<string, array{0: string, 1: string}>  $variables  cle => [libelle, exemple]
     * @param  array<string, array{label: string, kind: string, columns?: array<string, string>}>|\Closure  $datasets  donnees : `details`
     *         (libelle et valeur) ou `table` (colonnes cle => libelle) ; une fonction quand un libelle vient des reglages (lus au premier usage)
     * @param  \Closure(): array  $defaultDesign  modele d'origine (voir Design)
     * @param  \Closure(): DocumentData  $sample  donnees d'exemple de l'apercu
     */
    public function __construct(
        public readonly string $key,
        public readonly string $kind,
        public readonly string $label,
        public readonly string $group,
        public readonly string $description,
        public readonly array $variables,
        private array|\Closure $datasets,
        private readonly \Closure $defaultDesign,
        private readonly \Closure $sample,
    ) {}

    /** @return array<string, array{label: string, kind: string, columns?: array<string, string>}> */
    public function datasets(): array
    {
        if ($this->datasets instanceof \Closure) {
            $this->datasets = ($this->datasets)();
        }

        return $this->datasets;
    }

    public function defaultDesign(): array
    {
        return Design::normalize(($this->defaultDesign)(), $this);
    }

    public function sample(): DocumentData
    {
        return ($this->sample)();
    }

    /** @return array<string, array{0: string, 1: string}> variables propres au document, puis celles de tous les documents */
    public function allVariables(): array
    {
        return $this->variables + GlobalVariables::definitions();
    }

    /** @return array<string, string> cle => libelle des donnees d'un genre (details ou table) */
    public function datasetsOf(string $kind): array
    {
        return array_map(fn (array $dataset) => $dataset['label'], array_filter($this->datasets(), fn (array $dataset) => $dataset['kind'] === $kind));
    }
}
