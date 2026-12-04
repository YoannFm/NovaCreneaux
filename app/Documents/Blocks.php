<?php

namespace App\Documents;

/**
 * Description unique des blocs d'un modele et de leurs reglages : sert a normaliser ce qui est enregistre (toute
 * valeur inconnue ou hors bornes revient a sa valeur par defaut), a construire le panneau de l'editeur et au rendu.
 *
 * Types de champ : color (#rrggbb, « primary » = couleur principale, « muted » = texte discret, '' = herite), number (min, max),
 * select (options), font (une cle de FONTS), toggle, text (texte simple avec variables), rich (texte mis en forme,
 * edite dans le document), variable (une variable du document), dataset (donnees du document : liste ou tableau),
 * columns (colonnes choisies d'un tableau), widget (un bloc du site declare par la page), image (une image de
 * DocumentImages, '' = aucune), images (plusieurs, dans l'ordre).
 * Un champ commun peut porter un 5e element : les genres de document ou il a un sens.
 */
final class Blocks
{
    public const MAX_BLOCKS = 200;

    public const FONTS = [
        'arial' => ['Arial', 'Arial, Helvetica, sans-serif'],
        'verdana' => ['Verdana', 'Verdana, Geneva, sans-serif'],
        'trebuchet' => ['Trebuchet MS', "'Trebuchet MS', Helvetica, sans-serif"],
        'georgia' => ['Georgia', 'Georgia, serif'],
        'times' => ['Times New Roman', "'Times New Roman', Times, serif"],
        'courier' => ['Courier New', "'Courier New', Courier, monospace"],
        'dejavu' => ['DejaVu Sans (PDF)', "'DejaVu Sans', sans-serif"],
    ];

    /** Reglages communs a tous les blocs : cle => [libelle, type, options, groupe] */
    public const COMMON = [
        'align' => ['Alignement', 'select', ['left' => 'Gauche', 'center' => 'Centre', 'right' => 'Droite', 'justify' => 'Justifié'], 'Texte'],
        'color' => ['Couleur du texte', 'color', ['allow_empty' => true], 'Texte'],
        'font' => ['Police', 'font', ['allow_empty' => true], 'Texte'],
        'font_size' => ['Taille du texte (px, 0 = celle du document)', 'number', ['min' => 0, 'max' => 72], 'Texte'],
        'font_weight' => ['Graisse', 'select', ['' => 'Normale', 'bold' => 'Gras'], 'Texte'],
        'italic' => ['Italique', 'toggle', [], 'Texte'],
        'uppercase' => ['Majuscules', 'toggle', [], 'Texte'],
        'letter_spacing' => ['Espacement des lettres (px)', 'number', ['min' => 0, 'max' => 20], 'Texte'],
        'line_height' => ['Interligne (%, 0 = celui du document)', 'number', ['min' => 0, 'max' => 300], 'Texte'],
        'background' => ['Fond', 'color', ['allow_empty' => true], 'Fond et bordure'],
        'border_width' => ['Épaisseur de la bordure (px)', 'number', ['min' => 0, 'max' => 20], 'Fond et bordure'],
        'border_style' => ['Style de la bordure', 'select', ['solid' => 'Pleine', 'dashed' => 'Tirets', 'dotted' => 'Pointillés', 'double' => 'Double'], 'Fond et bordure'],
        'border_color' => ['Couleur de la bordure', 'color', [], 'Fond et bordure'],
        'border_sides' => ['Côtés de la bordure', 'select', ['all' => 'Tous', 'top' => 'Haut', 'bottom' => 'Bas', 'topbottom' => 'Haut et bas', 'left' => 'Gauche'], 'Fond et bordure'],
        'radius' => ['Angles arrondis (px)', 'number', ['min' => 0, 'max' => 60], 'Fond et bordure'],
        'padding_top' => ['Marge intérieure en haut (px)', 'number', ['min' => 0, 'max' => 120], 'Espacement'],
        'padding_bottom' => ['Marge intérieure en bas (px)', 'number', ['min' => 0, 'max' => 120], 'Espacement'],
        'padding_x' => ['Marge intérieure sur les côtés (px, -1 = celle du document)', 'number', ['min' => -1, 'max' => 120], 'Espacement'],
        'margin_x' => ['Retrait du bloc sur les côtés (px, -1 = marge du document)', 'number', ['min' => -1, 'max' => 200], 'Espacement'],
        'margin_bottom' => ['Espace après le bloc (px)', 'number', ['min' => 0, 'max' => 120], 'Espacement'],
        'show_if' => ['Afficher seulement selon la variable', 'variable', [], 'Affichage'],
        'show_when' => ['Condition', 'select', ['filled' => 'si elle est renseignée', 'empty' => 'si elle est vide'], 'Affichage'],
        // Page du site : les blocs consecutifs coches forment une carte (fond et bordure du style de la page)
        'in_card' => ['Dans la carte de la page', 'toggle', [], 'Affichage', ['page']],
        // Page du site : largeur du bloc sur ordinateur (grille de 12 colonnes) ; sur telephone, toute la largeur
        'span' => ['Largeur du bloc (ordinateur)', 'select', self::SPANS, 'Espacement', ['page']],
    ];

    public const SPANS = ['12' => 'Toute la largeur', '9' => 'Trois quarts', '8' => 'Deux tiers', '6' => 'La moitié', '4' => 'Un tiers', '3' => 'Un quart'];

    public const COMMON_DEFAULTS = [
        'align' => 'left', 'color' => '', 'font' => '', 'font_size' => 0, 'font_weight' => '', 'italic' => false, 'uppercase' => false, 'letter_spacing' => 0,
        'line_height' => 0, 'background' => '', 'border_width' => 0, 'border_style' => 'solid', 'border_color' => '#e5e7eb',
        'border_sides' => 'all', 'radius' => 0, 'padding_top' => 0, 'padding_bottom' => 0, 'padding_x' => -1, 'margin_x' => 0, 'margin_bottom' => 14,
        'show_if' => '', 'show_when' => 'filled', 'in_card' => false, 'span' => '12',
    ];

    /**
     * Types de bloc : libelle, explication montree dans l'editeur (help), icone, documents ou il a un sens (mail, pdf), reglages propres [cle => [libelle, type,
     * options]] et valeurs par defaut (qui completent COMMON_DEFAULTS).
     */
    public const TYPES = [
        'heading' => ['label' => 'Titre', 'help' => 'Un titre de section, en grand et en gras.', 'icon' => 'bi-type-h1', 'kinds' => ['mail', 'pdf', 'page'], 'fields' => [
            'html' => ['Texte', 'rich', []],
        ], 'defaults' => ['html' => 'Titre', 'font_size' => 20, 'font_weight' => 'bold', 'line_height' => 125]],
        'text' => ['label' => 'Texte', 'help' => 'Un paragraphe. Sélectionnez des mots pour les mettre en gras, en couleur ou en lien.', 'icon' => 'bi-text-paragraph', 'kinds' => ['mail', 'pdf', 'page'], 'fields' => [
            'html' => ['Texte', 'rich', []],
        ], 'defaults' => ['html' => 'Votre texte']],
        'button' => ['label' => 'Bouton', 'help' => 'Un bouton qui ouvre une adresse (par exemple la page Mes réservations). Son texte et son adresse se règlent ici.', 'icon' => 'bi-hand-index', 'kinds' => ['mail', 'page'], 'fields' => [
            'label' => ['Texte du bouton', 'text', []],
            'url' => ['Adresse du lien (https://..., mailto:..., une variable, ou /page du site)', 'text', []],
            'button_color' => ['Couleur du bouton', 'color', []],
            'button_text_color' => ['Couleur du texte du bouton', 'color', ['auto' => true]],
            'button_radius' => ['Arrondi du bouton (px)', 'number', ['min' => 0, 'max' => 40]],
            'button_padding' => ['Hauteur du bouton (px de marge)', 'number', ['min' => 4, 'max' => 30]],
            'full_width' => ['Toute la largeur', 'toggle', []],
        ], 'defaults' => ['label' => 'Ouvrir', 'url' => '', 'button_color' => 'primary', 'button_text_color' => 'auto', 'button_radius' => 4,
            'button_padding' => 12, 'full_width' => false, 'align' => 'center', 'padding_top' => 12, 'padding_bottom' => 12]],
        'bar' => ['label' => 'Bandeau de couleur', 'help' => 'Une bande de couleur pleine, pour décorer le haut ou le bas du document.', 'icon' => 'bi-square-fill', 'kinds' => ['mail', 'pdf', 'page'], 'fields' => [
            'height' => ['Hauteur (px)', 'number', ['min' => 1, 'max' => 80]],
            'bar_color' => ['Couleur', 'color', []],
        ], 'defaults' => ['height' => 6, 'bar_color' => 'primary', 'padding_x' => 0, 'margin_bottom' => 0]],
        'divider' => ['label' => 'Séparateur', 'help' => 'Un trait horizontal qui sépare deux parties.', 'icon' => 'bi-dash-lg', 'kinds' => ['mail', 'pdf', 'page'], 'fields' => [
            'line_color' => ['Couleur du trait', 'color', []],
            'line_width' => ['Épaisseur du trait (px)', 'number', ['min' => 1, 'max' => 10]],
            'line_style' => ['Style du trait', 'select', ['solid' => 'Plein', 'dashed' => 'Tirets', 'dotted' => 'Pointillés']],
        ], 'defaults' => ['line_color' => '#e5e7eb', 'line_width' => 1, 'line_style' => 'solid']],
        'spacer' => ['label' => 'Espace', 'help' => 'Un espace vide, pour aérer entre deux blocs.', 'icon' => 'bi-arrows-vertical', 'kinds' => ['mail', 'pdf', 'page'], 'fields' => [
            'height' => ['Hauteur (px)', 'number', ['min' => 2, 'max' => 200]],
        ], 'defaults' => ['height' => 20, 'margin_bottom' => 0]],
        'logo' => ['label' => 'Logo du site', 'help' => 'Le logo envoyé dans Paramètres > Général.', 'icon' => 'bi-image', 'kinds' => ['mail', 'pdf', 'page'], 'fields' => [
            'width' => ['Largeur (px)', 'number', ['min' => 20, 'max' => 600]],
        ], 'defaults' => ['width' => 120]],
        'image' => ['label' => 'Image', 'help' => 'Une image de la bibliothèque (envoyez-la ici), avec un lien facultatif.', 'icon' => 'bi-card-image', 'kinds' => ['mail', 'pdf', 'page'], 'fields' => [
            'image' => ['Image', 'image', []],
            'width' => ['Largeur (px, 0 = toute la largeur)', 'number', ['min' => 0, 'max' => 1600]],
            'alt' => ['Description (lue par les lecteurs d\'écran)', 'text', []],
            'link' => ['Lien au clic (facultatif : https://..., ou /page du site)', 'text', []],
        ], 'defaults' => ['image' => '', 'width' => 0, 'alt' => '', 'link' => '', 'align' => 'center']],
        'columns' => ['label' => 'Deux colonnes', 'help' => 'Deux textes côte à côte (l\'un sous l\'autre sur téléphone).', 'icon' => 'bi-layout-split', 'kinds' => ['mail', 'pdf', 'page'], 'fields' => [
            'left' => ['Colonne de gauche', 'rich', []],
            'right' => ['Colonne de droite', 'rich', []],
            'split' => ['Largeur de la colonne de gauche (%)', 'number', ['min' => 20, 'max' => 80]],
            'gap' => ['Espace entre les colonnes (px)', 'number', ['min' => 0, 'max' => 60]],
        ], 'defaults' => ['left' => 'Colonne de gauche', 'right' => 'Colonne de droite', 'split' => 50, 'gap' => 16]],
        'details' => ['label' => 'Liste de détails', 'help' => 'Une liste « libellé : valeur » remplie à l\'envoi (ressource, créneau, date...).', 'icon' => 'bi-card-list', 'kinds' => ['mail', 'pdf'], 'fields' => [
            'dataset' => ['Données', 'dataset', ['kind' => 'details']],
            'label_color' => ['Couleur des libellés', 'color', []],
            'line_color' => ['Couleur des traits', 'color', ['allow_empty' => true]],
            'label_width' => ['Largeur des libellés (%)', 'number', ['min' => 15, 'max' => 70]],
            'bold_values' => ['Valeurs en gras', 'toggle', []],
        ], 'defaults' => ['dataset' => '', 'label_color' => '#6b7280', 'line_color' => '#eeeeee', 'label_width' => 38, 'bold_values' => false]],
        'table' => ['label' => 'Tableau de données', 'help' => 'Un tableau rempli à l\'envoi (liste des réservations...) : choisissez ses colonnes et leur ordre.', 'icon' => 'bi-table', 'kinds' => ['mail', 'pdf'], 'fields' => [
            'dataset' => ['Données', 'dataset', ['kind' => 'table']],
            'columns' => ['Colonnes affichées (dans l\'ordre)', 'columns', []],
            'header_background' => ['Fond de l\'en-tête', 'color', ['allow_empty' => true]],
            'header_color' => ['Texte de l\'en-tête', 'color', []],
            'header_uppercase' => ['En-tête en majuscules', 'toggle', []],
            'zebra' => ['Une ligne sur deux colorée', 'color', ['allow_empty' => true]],
            'line_color' => ['Couleur des traits', 'color', ['allow_empty' => true]],
            'grid' => ['Traits verticaux (grille)', 'toggle', []],
            'cell_padding' => ['Marge des cellules (px)', 'number', ['min' => 0, 'max' => 20]],
            'group_titles' => ['Titres des groupes (jour, créneau)', 'toggle', []],
            'group_color' => ['Couleur des titres de groupe', 'color', []],
            'check_column' => ['Colonne « case à cocher »', 'toggle', []],
            'signature_column' => ['Colonne « signature »', 'toggle', []],
        ], 'defaults' => ['dataset' => '', 'columns' => [], 'header_background' => '', 'header_color' => '#6b7280', 'header_uppercase' => true,
            'zebra' => '', 'line_color' => '#d1d5db', 'grid' => false, 'cell_padding' => 5, 'group_titles' => true, 'group_color' => '#1f2933',
            'check_column' => false, 'signature_column' => false]],
        'page_break' => ['label' => 'Saut de page', 'help' => 'Le contenu qui suit commence sur une nouvelle page du PDF.', 'icon' => 'bi-file-break', 'kinds' => ['pdf'], 'fields' => [], 'defaults' => ['margin_bottom' => 0]],
        // Bloc du site (formulaire de connexion, grille des creneaux...) : declare par la page (DocumentType::$widgets),
        // qui en donne aussi les reglages propres ; son fonctionnement ne change pas
        'widget' => ['label' => 'Bloc du site', 'help' => 'Une partie de la page qui fonctionne (formulaire, créneaux...) : déplacez-la et réglez son apparence, son fonctionnement ne change pas.', 'icon' => 'bi-puzzle', 'kinds' => ['page'], 'fields' => [
            'widget' => ['Bloc', 'widget', []],
        ], 'defaults' => ['widget' => '']],
    ];

    /** @return array<string, mixed> valeurs par defaut d'un type de bloc */
    public static function defaults(string $type): array
    {
        return (self::TYPES[$type]['defaults'] ?? []) + self::COMMON_DEFAULTS;
    }

    /** @return array<string, array> tous les champs d'un type : propres puis communs (ceux du genre de document, s'il est donne) */
    public static function fields(string $type, ?string $kind = null): array
    {
        $common = array_filter(self::COMMON, fn (array $field) => $kind === null || ! isset($field[4]) || in_array($kind, $field[4], true));

        return (self::TYPES[$type]['fields'] ?? []) + $common;
    }

    /** Pile de polices CSS d'une cle de FONTS, ou null. */
    public static function fontStack(string $key): ?string
    {
        return self::FONTS[$key][1] ?? null;
    }
}
