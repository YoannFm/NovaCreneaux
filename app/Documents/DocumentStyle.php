<?php

namespace App\Documents;

/** Reglages generaux d'un modele (fond, carte, police, couleurs ; format de page pour un PDF), decrits comme ceux des blocs. */
final class DocumentStyle
{
    /** cle => [libelle, type, options, documents ou il a un sens] */
    public const FIELDS = [
        'primary' => ['Couleur principale (« couleur des e-mails » suit Paramètres > E-mail)', 'color', [], ['mail', 'pdf']],
        'background' => ['Fond autour du document', 'color', [], ['mail']],
        'card_background' => ['Fond du document', 'color', [], ['mail', 'pdf']],
        'card_border_width' => ['Bordure du document (px)', 'number', ['min' => 0, 'max' => 10], ['mail']],
        'card_border_color' => ['Couleur de la bordure du document', 'color', [], ['mail']],
        'card_radius' => ['Angles arrondis du document (px)', 'number', ['min' => 0, 'max' => 40], ['mail']],
        'width' => ['Largeur du document (px)', 'number', ['min' => 320, 'max' => 900], ['mail']],
        'padding' => ['Marge intérieure des blocs (px)', 'number', ['min' => 0, 'max' => 80], ['mail', 'pdf']],
        'font' => ['Police', 'font', [], ['mail', 'pdf']],
        'font_size' => ['Taille du texte (px)', 'number', ['min' => 8, 'max' => 32], ['mail', 'pdf']],
        'line_height' => ['Interligne (%)', 'number', ['min' => 100, 'max' => 250], ['mail', 'pdf']],
        'text_color' => ['Couleur du texte', 'color', [], ['mail', 'pdf']],
        'link_color' => ['Couleur des liens', 'color', [], ['mail', 'pdf']],
        'paper' => ['Format de la page', 'select', ['A4' => 'A4', 'A3' => 'A3', 'A5' => 'A5', 'letter' => 'Lettre US'], ['pdf']],
        'orientation' => ['Orientation', 'select', ['portrait' => 'Portrait', 'landscape' => 'Paysage'], ['pdf']],
        'page_margin' => ['Marges de la page (mm)', 'number', ['min' => 5, 'max' => 40], ['pdf']],
        'footer' => ['Pied de page (texte, variables permises)', 'text', [], ['pdf']],
        'page_numbers' => ['Numéro de page en bas à droite', 'toggle', [], ['pdf']],
    ];

    public const DEFAULTS = [
        'primary' => 'primary', 'background' => '#f4f5f7', 'card_background' => '#ffffff', 'card_border_width' => 1,
        'card_border_color' => '#e5e7eb', 'card_radius' => 8, 'width' => 520, 'padding' => 28, 'font' => 'arial', 'font_size' => 15,
        'line_height' => 155, 'text_color' => '#1f2933', 'link_color' => 'primary', 'paper' => 'A4', 'orientation' => 'portrait', 'page_margin' => 15,
        'footer' => 'Édité le {{ aujourdhui }} à {{ heure }}', 'page_numbers' => true,
    ];

    /** Style d'origine des PDF : police qui a tous les accents et symboles, texte plus petit qu'a l'ecran. */
    public const PDF_DEFAULTS = ['font' => 'dejavu', 'font_size' => 13, 'line_height' => 140, 'padding' => 0] + self::DEFAULTS;

    /** Reglages propres a la page d'un PDF : un theme ou « le meme style pour tous » ne les change pas. */
    public const PAGE_KEYS = ['paper', 'orientation', 'page_margin', 'footer', 'page_numbers'];

    /** Style d'origine d'un genre de document. */
    public static function defaults(string $kind): array
    {
        return $kind === DocumentType::PDF ? self::PDF_DEFAULTS : self::DEFAULTS;
    }

    /** Apparence d'un style (fond, police, couleurs...), sans les reglages de la page. */
    public static function look(array $style): array
    {
        return array_diff_key($style, array_flip(self::PAGE_KEYS));
    }

    /** @return array<string, array> champs utiles a ce genre de document */
    public static function fields(string $kind): array
    {
        return array_filter(self::FIELDS, fn (array $field) => in_array($kind, $field[3], true));
    }
}
