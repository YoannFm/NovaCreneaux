<?php

namespace App\Documents;

use App\Support\SafeStyleAttributeSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer as SymfonySanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Texte d'un bloc : mise en forme limitee (gras, italique, souligne, barre, couleur, lien, listes) et variables
 * `{{ cle }}`. Le HTML est nettoye a l'enregistrement et au rendu ; une variable est remplacee par sa valeur echappee,
 * jamais interpretee comme du HTML.
 */
final class RichText
{
    public const MAX_LENGTH = 20000;
    public const VARIABLE = '/\{\{\s*([a-z][a-z0-9_]*)\s*\}\}/';
    /** Lien vers une variable (`href="{{ lien }}"`) : garde a travers le nettoyeur sous une adresse de remplacement. */
    private const VARIABLE_LINK = '/href="\{\{\s*([a-z][a-z0-9_]*)\s*\}\}"/';
    private const LINK_PLACEHOLDER = 'https://variable.invalid/';
    private const SAFE_LINK = '#^(https?://|mailto:|tel:)#i';

    private static ?SymfonySanitizer $sanitizer = null;

    public static function clean(mixed $html): string
    {
        if (! is_string($html) || trim($html) === '') {
            return '';
        }

        $html = preg_replace(self::VARIABLE_LINK, 'href="' . self::LINK_PLACEHOLDER . '$1"', mb_substr($html, 0, self::MAX_LENGTH));
        $clean = self::sanitizer()->sanitize($html);

        return preg_replace('#href="' . preg_quote(self::LINK_PLACEHOLDER, '#') . '([a-z][a-z0-9_]*)"#', 'href="{{ $1 }}"', $clean);
    }

    /** Texte simple (bouton, objet d'un e-mail) : sans balise, sur une ligne. */
    public static function plain(mixed $text, int $max = 500): string
    {
        return is_string($text) ? mb_substr(trim(preg_replace('/\s+/u', ' ', strip_tags($text))), 0, $max) : '';
    }

    /**
     * Remplace les variables d'un texte mis en forme ; une variable inconnue devient vide. Dans un lien, la valeur
     * n'est gardee que si c'est une adresse http(s), mailto ou tel (sinon le lien ne mene nulle part).
     */
    public static function fill(string $html, array $variables): string
    {
        // Un seul passage : une valeur qui contient elle-meme `{{ ... }}` n'est jamais remplacee a son tour
        $pattern = '/' . trim(self::VARIABLE_LINK, '/') . '|' . trim(self::VARIABLE, '/') . '/';

        return preg_replace_callback($pattern, function (array $m) use ($variables) {
            if (($m[1] ?? '') !== '') {
                $url = trim((string) ($variables[$m[1]] ?? ''));

                return 'href="' . (preg_match(self::SAFE_LINK, $url) ? e($url) : '#') . '"';
            }

            return nl2br(e((string) ($variables[$m[2]] ?? '')));
        }, $html);
    }

    /** Remplace les variables d'un texte simple ; le resultat n'est pas echappe (a echapper la ou il est place). */
    public static function fillPlain(string $text, array $variables): string
    {
        return preg_replace_callback(self::VARIABLE, fn (array $m) => (string) ($variables[$m[1]] ?? ''), $text);
    }

    private static function sanitizer(): SymfonySanitizer
    {
        return self::$sanitizer ??= new SymfonySanitizer(
            (new HtmlSanitizerConfig())
                ->allowElement('p', ['style'])
                ->allowElement('br')
                ->allowElement('strong')->allowElement('b')
                ->allowElement('em')->allowElement('i')
                ->allowElement('u')->allowElement('s')->allowElement('strike')
                ->allowElement('sub')->allowElement('sup')
                ->allowElement('span', ['style'])
                ->allowElement('div', ['style'])
                ->allowElement('ul')->allowElement('ol')->allowElement('li')
                ->allowElement('a', ['href', 'style'])
                ->forceAttribute('a', 'rel', 'noopener noreferrer')
                ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
                ->withAttributeSanitizer(new SafeStyleAttributeSanitizer())
                ->withMaxInputLength(self::MAX_LENGTH * 2)
        );
    }
}
