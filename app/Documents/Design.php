<?php

namespace App\Documents;

/**
 * Modele d'un document : objet (e-mail), style general et liste de blocs.
 *
 *   ['subject' => 'Réservation confirmée - {{ site }}', 'style' => [...DocumentStyle], 'blocks' => [['type' => 'text', 'props' => [...]]]]
 *
 * normalize() est le seul passage vers la base et le rendu : un type de bloc inconnu ou hors de son genre de document
 * est retire, toute valeur invalide reprend sa valeur par defaut, le texte mis en forme est nettoye.
 */
final class Design
{
    public const SUBJECT_MAX = 200;

    public static function normalize(mixed $raw, DocumentType $type): array
    {
        $raw = is_array($raw) ? $raw : [];
        $blocks = [];
        foreach (array_slice(is_array($raw['blocks'] ?? null) ? $raw['blocks'] : [], 0, Blocks::MAX_BLOCKS) as $block) {
            if (is_array($block) && in_array($type->kind, Blocks::TYPES[$block['type'] ?? '']['kinds'] ?? [], true)) {
                $blocks[] = ['type' => $block['type'], 'props' => self::props($block['type'], is_array($block['props'] ?? null) ? $block['props'] : [], $type)];
            }
        }

        $style = [];
        foreach (DocumentStyle::fields($type->kind) as $key => [, $fieldType, $options]) {
            $style[$key] = self::value($fieldType, $options, $raw['style'][$key] ?? null, DocumentStyle::DEFAULTS[$key], $type, []);
        }

        return array_filter([
            'subject' => $type->kind === DocumentType::MAIL ? (RichText::plain($raw['subject'] ?? '', self::SUBJECT_MAX) ?: $type->label) : null,
            'style' => $style,
            'blocks' => $blocks,
        ], fn ($value) => $value !== null);
    }

    private static function props(string $blockType, array $raw, DocumentType $type): array
    {
        $defaults = Blocks::defaults($blockType);
        $props = [];
        foreach (Blocks::fields($blockType) as $key => [, $fieldType, $options]) {
            $props[$key] = self::value($fieldType, $options, $raw[$key] ?? null, $defaults[$key] ?? null, $type, $props + $raw);
        }

        return $props;
    }

    /** Valeur d'un champ, ou sa valeur par defaut si elle n'est pas valide. $block : autres valeurs du bloc (colonnes d'un tableau). */
    private static function value(string $fieldType, array $options, mixed $value, mixed $default, DocumentType $type, array $block): mixed
    {
        if ($value === null) {
            return $default;
        }

        return match ($fieldType) {
            'color' => self::color($value, $options, $default),
            'number' => is_numeric($value) ? max($options['min'] ?? PHP_INT_MIN, min($options['max'] ?? PHP_INT_MAX, (int) $value)) : $default,
            'select' => is_string($value) && array_key_exists($value, $options) ? $value : $default,
            'font' => is_string($value) && (isset(Blocks::FONTS[$value]) || ($value === '' && ($options['allow_empty'] ?? false))) ? $value : $default,
            'toggle' => filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? $default,
            'text' => RichText::plain($value),
            'rich' => RichText::clean($value),
            'variable' => is_string($value) && ($value === '' || array_key_exists($value, $type->allVariables())) ? $value : $default,
            'dataset' => is_string($value) && ($value === '' || array_key_exists($value, $type->datasetsOf($options['kind']))) ? $value : $default,
            'columns' => self::columns($value, $type, (string) ($block['dataset'] ?? '')),
            default => $default,
        };
    }

    private static function color(mixed $value, array $options, mixed $default): mixed
    {
        if (! is_string($value)) {
            return $default;
        }
        $value = strtolower(trim($value));
        $valid = preg_match('/^#[0-9a-f]{6}$/', $value) || $value === 'primary'
            || ($value === '' && ($options['allow_empty'] ?? false)) || ($value === 'auto' && ($options['auto'] ?? false));

        return $valid ? $value : $default;
    }

    /** Colonnes connues du tableau choisi, sans doublon, dans l'ordre donne. */
    private static function columns(mixed $value, DocumentType $type, string $dataset): array
    {
        $known = array_keys($type->datasets()[$dataset]['columns'] ?? []);

        return is_array($value) ? array_values(array_unique(array_intersect(array_filter($value, 'is_string'), $known))) : [];
    }
}
