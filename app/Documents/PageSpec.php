<?php

namespace App\Documents;

/**
 * Ce qu'une page du site ajoute a un document : sa vue Blade (qui inclut `documents.page`), ses blocs du site
 * (widgets : formulaire de connexion, grille des creneaux...) et les donnees de son apercu dans l'editeur.
 *
 * Un widget : cle => [label, icon, view (vue Blade du bloc, qui recoit les variables de la page et `$options`),
 * required (le bloc ne peut pas etre retire : sans lui la page ne sert plus), fields (reglages propres
 * [libelle, type, options], types text, toggle, select, number, color), defaults].
 */
final class PageSpec
{
    private const WIDGET_FIELD_TYPES = ['text', 'toggle', 'select', 'number', 'color'];

    /**
     * @param  string  $view  vue de la page (celle que le controleur affiche)
     * @param  array<string, array>  $widgets  blocs du site, voir ci-dessus
     * @param  \Closure(): array  $preview  variables de la vue pour l'apercu de l'editeur
     * @param  ?\Closure(array): array  $values  valeurs des variables du document, d'apres les variables de la vue
     */
    public function __construct(
        public readonly string $view,
        public readonly array $widgets,
        private readonly \Closure $preview,
        private readonly ?\Closure $values = null,
    ) {
        foreach ($widgets as $name => $widget) {
            $valid = is_string($name) && preg_match('/^[a-z][a-z0-9_]*$/', $name) && is_array($widget)
                && is_string($widget['label'] ?? null) && is_string($widget['view'] ?? null)
                && is_array($widget['fields'] ?? []) && is_array($widget['defaults'] ?? []);
            foreach ($valid ? $widget['fields'] ?? [] : [] as $key => $field) {
                $valid = $valid && is_string($key) && is_array($field) && is_string($field[0] ?? null) && in_array($field[1] ?? null, self::WIDGET_FIELD_TYPES, true);
            }
            if (! $valid) {
                throw new \InvalidArgumentException("Page {$view} : bloc du site « {$name} » invalide.");
            }
        }
    }

    public function widget(string $name): ?array
    {
        $widget = $this->widgets[$name] ?? null;

        if ($widget === null) {
            return null;
        }
        $widget += ['icon' => 'bi-puzzle', 'required' => false, 'fields' => [], 'defaults' => []];
        $widget['fields'] = array_map(fn (array $field) => $field + [2 => []], $widget['fields']);

        return $widget;
    }

    /** @return list<string> blocs que la page doit toujours avoir */
    public function requiredWidgets(): array
    {
        return array_keys(array_filter($this->widgets, fn (array $widget) => $widget['required'] ?? false));
    }

    public function previewData(): array
    {
        return ($this->preview)();
    }

    public function values(array $viewData): array
    {
        return $this->values === null ? [] : ($this->values)($viewData);
    }
}
