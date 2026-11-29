<?php

namespace App\Documents;

/**
 * Un document personnalisable : un e-mail, un PDF ou une page du site (ou d'une extension). Decrit ses variables (texte),
 * ses donnees (listes de details et tableaux), son modele d'origine et des exemples pour l'apercu.
 */
final class DocumentType
{
    public const MAIL = 'mail';
    public const PDF = 'pdf';
    public const PAGE = 'page';
    public const KINDS = [self::MAIL, self::PDF, self::PAGE];
    /** Nom d'une variable ou d'une donnee : celui qu'on ecrit `{{ nom }}` */
    private const NAME = '/^[a-z][a-z0-9_]*$/';

    private ?array $checkedDatasets = null;

    /**
     * @param  string  $key  identifiant (`mail.reservation_confirmed`, `presences.pdf` pour une extension)
     * @param  array<string, array{0: string, 1: string}>  $variables  cle => [libelle, exemple]
     * @param  array<string, array{label: string, kind: string, columns?: array<string, string>}>|\Closure  $datasets  donnees : `details`
     *         (libelle et valeur) ou `table` (colonnes cle => libelle) ; une fonction quand un libelle vient des reglages (lus au premier usage)
     * @param  \Closure(): array  $defaultDesign  modele d'origine (voir Design)
     * @param  \Closure(): DocumentData  $sample  donnees d'exemple de l'apercu
     * @param  ?PageSpec  $page  vue, blocs du site et apercu d'une page (genre page seulement)
     */
    public function __construct(
        public readonly string $key,
        public readonly string $kind,
        public readonly string $label,
        public readonly string $group,
        public readonly string $description,
        public readonly array $variables,
        private readonly array|\Closure $datasets,
        private readonly \Closure $defaultDesign,
        private readonly \Closure $sample,
        public readonly ?PageSpec $page = null,
    ) {
        // Verifie ce qu'une extension declare : une erreur ici la desactive avec un message clair, au lieu d'une page 500
        if (! in_array($kind, self::KINDS, true)) {
            throw new \InvalidArgumentException("Document {$key} : genre « {$kind} » inconnu (mail, pdf ou page).");
        }
        if (($kind === self::PAGE) !== ($page !== null)) {
            throw new \InvalidArgumentException("Document {$key} : une page (et seulement une page) décrit sa vue et ses blocs du site.");
        }
        foreach ($variables as $name => $variable) {
            if (! is_string($name) || ! preg_match(self::NAME, $name) || ! is_array($variable) || ! is_string($variable[0] ?? null) || ! is_string($variable[1] ?? null)) {
                throw new \InvalidArgumentException("Document {$key} : variable « {$name} » invalide (nom en minuscules => [libellé, exemple]).");
            }
        }
    }

    /**
     * @return array<string, array{label: string, kind: string, columns?: array<string, string>}> donnees declarees (lues au premier
     *         usage) ; une entree mal formee (extension) est ignoree
     */
    public function datasets(): array
    {
        if ($this->checkedDatasets === null) {
            $declared = $this->datasets instanceof \Closure ? ($this->datasets)() : $this->datasets;
            $this->checkedDatasets = array_filter(is_array($declared) ? $declared : [], fn ($dataset, $name) => is_string($name) && preg_match(self::NAME, $name)
                && is_array($dataset) && is_string($dataset['label'] ?? null) && in_array($dataset['kind'] ?? null, ['details', 'table'], true)
                && ($dataset['kind'] === 'details' || (is_array($dataset['columns'] ?? null) && array_filter($dataset['columns'], 'is_string') === $dataset['columns'])),
                ARRAY_FILTER_USE_BOTH);
        }

        return $this->checkedDatasets;
    }

    public function defaultDesign(): array
    {
        return Design::normalize(($this->defaultDesign)(), $this);
    }

    public function sample(): DocumentData
    {
        $sample = ($this->sample)();

        return $sample instanceof DocumentData ? $sample : new DocumentData();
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
