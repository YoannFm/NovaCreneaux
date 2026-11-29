<?php

namespace App\Documents;

use Illuminate\Http\Request;

/**
 * Affiche le contenu personnalisable d'une page du site, depuis sa vue Blade (`@include('documents.page', ['document' => cle])`).
 * Le modele en vigueur s'applique ; `?origine` dans l'adresse montre toujours le modele d'origine (une page
 * personnalisee cassee ne bloque personne). L'editeur rend la meme vue avec le modele en cours (preview()).
 */
final class PageView
{
    public const ORIGINAL = 'origine';
    private const PREVIEW = 'nc.page-preview';

    public function __construct(private DocumentTypes $types, private DocumentDesigns $designs, private DocumentRenderer $renderer, private Request $request) {}

    /** @param  array  $viewData  variables de la vue de la page (les blocs du site les recoivent) */
    public function render(string $key, array $viewData): string
    {
        $type = $this->types->find($key);
        $viewData = array_filter($viewData, fn ($name) => ! str_starts_with((string) $name, '__'), ARRAY_FILTER_USE_KEY);
        $preview = $this->request->attributes->get(self::PREVIEW);
        [$design, $mode] = match (true) {
            ($preview['key'] ?? null) === $key => [$preview['design'], $preview['mode']],
            $this->request->has(self::ORIGINAL) => [$type->defaultDesign(), DocumentRenderer::FINAL],
            default => [$this->designs->design($type), DocumentRenderer::FINAL],
        };

        return $this->renderer->render($type, $design, new DocumentData($type->page->values($viewData), [], $this->widgets($type, $viewData)), $mode);
    }

    /** Page complete (gabarit compris) avec un modele pas encore enregistre : apercu et canevas de l'editeur. */
    public function preview(DocumentType $type, array $design, string $mode): string
    {
        $this->request->attributes->set(self::PREVIEW, ['key' => $type->key, 'design' => $design, 'mode' => $mode]);

        return view($type->page->view, $type->page->previewData())->render();
    }

    /** @return array<string, \Closure(array): string> HTML de chaque bloc du site, avec ses reglages (`$options`) */
    private function widgets(DocumentType $type, array $viewData): array
    {
        return array_map(fn (array $widget) => fn (array $options) => view($widget['view'], ['options' => $options] + $viewData)->render(), $type->page->widgets);
    }
}
