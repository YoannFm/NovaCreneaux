<?php

namespace App\Support;

use App\Models\NavItem;

/**
 * Pied de page configurable de l'administration (Parametres > Pied de page, administrateurs seulement).
 *
 * Une liste d'elements - un lien ou un texte - enregistres sous le reglage JSON `admin_footer_items`.
 * Chaque element porte sa couleur, son alignement et sa mise en forme. La ligne de copyright du layout
 * n'est pas concernee : elle reste fixe. Une seule description sert au formulaire, a la validation,
 * a la normalisation et au rendu.
 */
final class AdminFooter
{
    public const SETTING = 'admin_footer_items';

    public const MAX_ITEMS = 10;

    public const TYPES = ['text', 'link'];

    public const ALIGNMENTS = ['left', 'center', 'right'];

    public const SIZES = ['sm', 'md', 'lg'];

    public const TEXT_MAX = 200;

    public const URL_MAX = 500;

    /** Tailles de police rendues, par cle. */
    private const SIZE_REM = ['sm' => '.72rem', 'md' => '.82rem', 'lg' => '1rem'];

    /** Valeurs par defaut d'un element neuf. */
    private const DEFAULTS = [
        'type'   => 'text',
        'text'   => '',
        'url'    => '',
        'color'  => '',
        'align'  => 'center',
        'bold'   => false,
        'italic' => false,
        'size'   => 'md',
    ];

    /**
     * Elements enregistres, nettoyes, prets a afficher.
     *
     * @return list<array<string, mixed>>
     */
    public static function items(): array
    {
        return self::normalize(json_decode((string) setting(self::SETTING, ''), true));
    }

    /**
     * Elements a afficher : ceux dont le contenu n'est pas vide (un lien exige aussi une adresse).
     *
     * @return list<array<string, mixed>>
     */
    public static function visibleItems(): array
    {
        return array_values(array_filter(
            self::items(),
            fn (array $item) => $item['text'] !== '' && ($item['type'] !== 'link' || $item['url'] !== ''),
        ));
    }

    /**
     * Garde une liste bien formee : type connu, textes tailles, couleur #RRGGBB ou vide,
     * adresse sure pour un lien, alignement et taille connus, booleens francs. Au plus MAX_ITEMS.
     *
     * @param  mixed  $raw
     * @return list<array<string, mixed>>
     */
    public static function normalize($raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        $items = [];
        foreach ($raw as $entry) {
            if (! is_array($entry)) {
                continue;
            }

            $type = in_array($entry['type'] ?? null, self::TYPES, true) ? $entry['type'] : self::DEFAULTS['type'];
            $url  = self::cleanUrl($type === 'link' ? ($entry['url'] ?? '') : '');

            $items[] = [
                'type'   => $type,
                'text'   => self::cleanText($entry['text'] ?? '', self::TEXT_MAX),
                'url'    => $url,
                'color'  => self::cleanColor($entry['color'] ?? ''),
                'align'  => in_array($entry['align'] ?? null, self::ALIGNMENTS, true) ? $entry['align'] : self::DEFAULTS['align'],
                'bold'   => self::flag($entry['bold'] ?? false),
                'italic' => self::flag($entry['italic'] ?? false),
                'size'   => in_array($entry['size'] ?? null, self::SIZES, true) ? $entry['size'] : self::DEFAULTS['size'],
            ];

            if (count($items) >= self::MAX_ITEMS) {
                break;
            }
        }

        return $items;
    }

    /** Un element vide, pour une nouvelle ligne du formulaire. */
    public static function blank(): array
    {
        return self::DEFAULTS;
    }

    /** Style CSS en ligne d'un element, pour le rendu du pied de page. */
    public static function style(array $item): string
    {
        $rules = [
            'text-align:' . $item['align'],
            'font-size:' . (self::SIZE_REM[$item['size']] ?? self::SIZE_REM['md']),
        ];
        if ($item['color'] !== '') {
            $rules[] = 'color:' . $item['color'];
        }
        if ($item['bold']) {
            $rules[] = 'font-weight:600';
        }
        if ($item['italic']) {
            $rules[] = 'font-style:italic';
        }

        return implode(';', $rules);
    }

    private static function cleanText($value, int $max): string
    {
        return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
    }

    private static function cleanUrl($value): string
    {
        $value = is_string($value) ? trim($value) : '';

        return ($value !== '' && mb_strlen($value) <= self::URL_MAX && NavItem::isSafeUrl($value)) ? $value : '';
    }

    private static function cleanColor($value): string
    {
        return is_string($value) && preg_match('/^#[0-9a-fA-F]{6}$/', $value) === 1 ? strtolower($value) : '';
    }

    private static function flag($value): bool
    {
        return in_array($value, [true, 1, '1', 'true', 'on'], true);
    }
}
