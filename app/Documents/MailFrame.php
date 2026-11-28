<?php

namespace App\Documents;

/**
 * Cadre commun des e-mails d'origine : bandeau a la couleur des e-mails, nom du site, titre, contenu, pied de page
 * (signature de Parametres > E-mail et mention d'envoi automatique). Utilise par les modeles d'origine du site et
 * des extensions ; une fois personnalise, chaque bloc se modifie comme les autres.
 */
final class MailFrame
{
    /** @param  list<array>  $content  blocs du contenu (voir block()) */
    public static function design(string $subject, string $title, array $content): array
    {
        $last = array_key_last($content);
        if ($last !== null) {
            $content[$last]['props']['margin_bottom'] = 24;
        }

        return [
            'subject' => $subject,
            'style' => DocumentStyle::DEFAULTS,
            'blocks' => [
                self::block('bar', ['height' => 6]),
                self::block('text', ['html' => '{{ site }}', 'padding_top' => 24, 'font_size' => 13, 'font_weight' => 'bold', 'uppercase' => true,
                    'letter_spacing' => 1, 'line_height' => 120, 'color' => '#6b7280']),
                self::block('heading', ['html' => e($title), 'margin_bottom' => 16]),
                ...$content,
                self::block('text', ['html' => '<p style="color: #374151">{{ signature }}</p><p>Message envoyé automatiquement par {{ site }} : merci de ne pas y répondre.</p>',
                    'background' => '#f9fafb', 'border_width' => 1, 'border_sides' => 'top', 'border_color' => '#e5e7eb',
                    'padding_top' => 16, 'padding_bottom' => 6, 'font_size' => 12, 'line_height' => 150, 'color' => '#6b7280', 'margin_bottom' => 0]),
            ],
        ];
    }

    public static function block(string $type, array $props = []): array
    {
        return ['type' => $type, 'props' => $props];
    }

    /** Petit texte gris (validite d'un lien, consigne). */
    public static function note(string $html, int $size = 14, string $color = '#555555'): array
    {
        return self::block('text', ['html' => $html, 'font_size' => $size, 'color' => $color]);
    }
}
