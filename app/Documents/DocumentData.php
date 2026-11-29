<?php

namespace App\Documents;

/**
 * Contenu d'un document au moment de l'envoi ou de l'apercu.
 *
 * - variables : cle => texte (echappe au rendu ; un saut de ligne devient un retour a la ligne) ;
 * - datasets : cle => liste de details [['label' => ..., 'value' => ...]] ou tableau
 *   ['groups' => [['title' => ?, 'subtitle' => ?, 'rows' => [[colonne => texte]], 'page_break' => ?]]] (un groupe par jour ou
 *   creneau ; page_break : le groupe commence une page du PDF). Une ligne peut porter `_colors` => [colonne => '#rrggbb'].
 */
final class DocumentData
{
    /** @param  array<string, string|int|null>  $variables  @param  array<string, array>  $datasets */
    /**
     * @param  array<string, \Closure(array): string>  $widgets  page du site : HTML de chaque bloc du site, d'apres ses reglages
     */
    public function __construct(public readonly array $variables = [], public readonly array $datasets = [], public readonly array $widgets = []) {}

    /** Un tableau d'un seul groupe, sans titre. */
    public static function table(array $rows): array
    {
        return ['groups' => [['title' => null, 'subtitle' => null, 'rows' => $rows]]];
    }
}
