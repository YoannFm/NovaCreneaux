<?php

namespace App\Documents;

/** Reglages generaux d'un modele (fond, carte, police, couleurs ; format de page pour un PDF), decrits comme ceux des blocs. */
final class DocumentStyle
{
    /** cle => [libelle, type, options, documents ou il a un sens, groupe du panneau de l'editeur] */
    public const FIELDS = [
        'primary' => ['Couleur principale (e-mail : celle de Paramètres > E-mail ; page : l\'accent du site)', 'color', [], ['mail', 'pdf', 'page'], 'Couleurs'],
        'background' => ['Fond autour du document', 'color', [], ['mail'], 'Couleurs'],
        'card_background' => ['Fond du document', 'color', [], ['mail', 'pdf'], 'Couleurs'],
        'card_border_width' => ['Bordure du document (px)', 'number', ['min' => 0, 'max' => 10], ['mail'], 'Carte'],
        'card_border_color' => ['Couleur de la bordure du document', 'color', [], ['mail'], 'Carte'],
        'card_radius' => ['Angles arrondis du document (px)', 'number', ['min' => 0, 'max' => 40], ['mail'], 'Carte'],
        'width' => ['Largeur du document (px)', 'number', ['min' => 320, 'max' => 900], ['mail'], 'Mise en page'],
        'padding' => ['Marge intérieure des blocs (px)', 'number', ['min' => 0, 'max' => 80], ['mail', 'pdf', 'page'], 'Mise en page'],
        'font' => ['Police', 'font', [], ['mail', 'pdf'], 'Texte'],
        'font_size' => ['Taille du texte (px)', 'number', ['min' => 8, 'max' => 32], ['mail', 'pdf'], 'Texte'],
        'line_height' => ['Interligne (%)', 'number', ['min' => 100, 'max' => 250], ['mail', 'pdf'], 'Texte'],
        'text_color' => ['Couleur du texte', 'color', [], ['mail', 'pdf'], 'Couleurs'],
        'link_color' => ['Couleur des liens', 'color', [], ['mail', 'pdf', 'page'], 'Couleurs'],
        'paper' => ['Format de la page', 'select', ['A4' => 'A4', 'A3' => 'A3', 'A5' => 'A5', 'letter' => 'Lettre US'], ['pdf'], 'Page du PDF'],
        'orientation' => ['Orientation', 'select', ['portrait' => 'Portrait', 'landscape' => 'Paysage'], ['pdf'], 'Page du PDF'],
        'page_margin' => ['Marges de la page (mm)', 'number', ['min' => 5, 'max' => 40], ['pdf'], 'Page du PDF'],
        'footer' => ['Pied de page (texte, variables permises)', 'text', [], ['pdf'], 'Page du PDF'],
        'page_numbers' => ['Numéro de page en bas à droite', 'toggle', [], ['pdf'], 'Page du PDF'],
        // Page du site : une couleur vide suit le theme (clair ou sombre) choisi par chacun
        'page_width' => ['Largeur du contenu (px, 0 = toute la largeur)', 'number', ['min' => 0, 'max' => 1600], ['page'], 'Mise en page'],
        'page_background' => ['Fond de la page (vide = celui du thème)', 'color', ['allow_empty' => true], ['page'], 'Couleurs'],
        'page_text' => ['Couleur du texte (vide = celle du thème)', 'color', ['allow_empty' => true], ['page'], 'Couleurs'],
        'page_font' => ['Police (vide = celle du site)', 'font', ['allow_empty' => true], ['page'], 'Texte'],
        'page_card_background' => ['Fond de la carte (vide = celui du thème)', 'color', ['allow_empty' => true], ['page'], 'Carte'],
        'page_card_border_width' => ['Bordure de la carte (px)', 'number', ['min' => 0, 'max' => 10], ['page'], 'Carte'],
        'page_card_border_color' => ['Couleur de la bordure de la carte', 'color', [], ['page'], 'Carte'],
        'page_card_radius' => ['Angles arrondis de la carte (px)', 'number', ['min' => 0, 'max' => 40], ['page'], 'Carte'],
        'page_card_padding' => ['Marge intérieure de la carte (px)', 'number', ['min' => 0, 'max' => 80], ['page'], 'Carte'],
        // Fond en image : une image (fixe ou qui defile avec la page) ou plusieurs en diaporama, sous un voile de couleur
        'page_bg_images' => ['Image de fond (plusieurs = diaporama)', 'images', [], ['page'], 'Fond en image'],
        'page_bg_mode' => ['Comportement de l\'image de fond', 'select', ['fixed' => 'Fixe (le contenu défile dessus)', 'scroll' => 'Défile avec la page',
            'slideshow' => 'Diaporama (les images se succèdent)'], ['page'], 'Fond en image'],
        'page_bg_size' => ['Taille de l\'image de fond', 'select', ['cover' => 'Couvrir toute la page', 'contain' => 'Image entière', 'repeat' => 'Motif répété'], ['page'], 'Fond en image'],
        'page_bg_interval' => ['Diaporama : secondes par image', 'number', ['min' => 3, 'max' => 60], ['page'], 'Fond en image'],
        'page_bg_overlay' => ['Voile sur l\'image (pour lire le texte)', 'color', ['allow_empty' => true], ['page'], 'Fond en image'],
        'page_bg_overlay_opacity' => ['Opacité du voile (%)', 'number', ['min' => 0, 'max' => 95], ['page'], 'Fond en image'],
    ];

    public const DEFAULTS = [
        'primary' => 'primary', 'background' => '#f4f5f7', 'card_background' => '#ffffff', 'card_border_width' => 1,
        'card_border_color' => '#e5e7eb', 'card_radius' => 8, 'width' => 520, 'padding' => 28, 'font' => 'arial', 'font_size' => 15,
        'line_height' => 155, 'text_color' => '#1f2933', 'link_color' => 'primary', 'paper' => 'A4', 'orientation' => 'portrait', 'page_margin' => 15,
        'footer' => 'Édité le {{ aujourdhui }} à {{ heure }}', 'page_numbers' => true,
        'page_width' => 0, 'page_background' => '', 'page_text' => '', 'page_font' => '', 'page_card_background' => '', 'page_card_border_width' => 2,
        'page_card_border_color' => 'primary', 'page_card_radius' => 4, 'page_card_padding' => 32,
        'page_bg_images' => [], 'page_bg_mode' => 'fixed', 'page_bg_size' => 'cover', 'page_bg_interval' => 8, 'page_bg_overlay' => '#000000',
        'page_bg_overlay_opacity' => 40,
    ];

    /** Style d'origine des PDF : police qui a tous les accents et symboles, texte plus petit qu'a l'ecran. */
    public const PDF_DEFAULTS = ['font' => 'dejavu', 'font_size' => 13, 'line_height' => 140, 'padding' => 0] + self::DEFAULTS;

    /** Reglages propres a la page d'un PDF : un theme ou « le meme style pour tous » ne les change pas. */
    public const PAGE_KEYS = ['paper', 'orientation', 'page_margin', 'footer', 'page_numbers'];

    /** Style d'origine d'un genre de document. */
    /** Style d'origine des pages du site : blocs sans marge propre, liens a la couleur d'accent. */
    public const PAGE_DEFAULTS = ['padding' => 0] + self::DEFAULTS;

    public static function defaults(string $kind): array
    {
        return match ($kind) {
            DocumentType::PDF => self::PDF_DEFAULTS,
            DocumentType::PAGE => self::PAGE_DEFAULTS,
            default => self::DEFAULTS,
        };
    }

    /** Mise en page propre a chaque page du site (connexion etroite, accueil en pleine largeur, ecran avec ses marges). */
    public const LAYOUT_KEYS = ['page_width', 'padding'];

    /** Apparence d'un style (fond, police, couleurs...), sans les reglages de page d'un PDF ni la mise en page d'une page du site. */
    public static function look(array $style, string $kind): array
    {
        return array_diff_key($style, array_flip($kind === DocumentType::PAGE ? [...self::PAGE_KEYS, ...self::LAYOUT_KEYS] : self::PAGE_KEYS));
    }

    /** @return array<string, array> champs utiles a ce genre de document */
    public static function fields(string $kind): array
    {
        return array_filter(self::FIELDS, fn (array $field) => in_array($kind, $field[3], true));
    }
}
