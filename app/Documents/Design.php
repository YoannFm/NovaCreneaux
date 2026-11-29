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
    /** Images d'un diaporama de fond */
    public const MAX_IMAGES = 10;

    public static function normalize(mixed $raw, DocumentType $type): array
    {
        $raw = is_array($raw) ? $raw : [];
        $blocks = [];
        foreach (array_slice(is_array($raw['blocks'] ?? null) ? $raw['blocks'] : [], 0, Blocks::MAX_BLOCKS) as $block) {
            if (is_array($block) && in_array($type->kind, Blocks::TYPES[$block['type'] ?? '']['kinds'] ?? [], true)) {
                $blocks[] = ['type' => $block['type'], 'props' => self::props($block['type'], is_array($block['props'] ?? null) ? $block['props'] : [], $type)];
            }
        }

        if ($type->page !== null) {
            $blocks = self::pageWidgets($blocks, $type);
        }

        $style = [];
        foreach (DocumentStyle::fields($type->kind) as $key => [, $fieldType, $options]) {
            $style[$key] = self::value($fieldType, $options, $raw['style'][$key] ?? null, DocumentStyle::defaults($type->kind)[$key], $type, []);
        }

        return array_filter([
            'subject' => $type->kind === DocumentType::MAIL ? (RichText::plain($raw['subject'] ?? '', self::SUBJECT_MAX) ?: $type->label) : null,
            'style' => $style,
            'blocks' => $blocks,
        ], fn ($value) => $value !== null);
    }

    /**
     * Blocs du site d'une page : un bloc inconnu ou en double est retire, un bloc obligatoire absent est remis a la
     * fin (une page sans son formulaire ne servirait plus a rien).
     */
    private static function pageWidgets(array $blocks, DocumentType $type): array
    {
        $seen = [];
        $blocks = array_values(array_filter($blocks, function (array $block) use (&$seen) {
            if ($block['type'] !== 'widget') {
                return true;
            }
            $name = $block['props']['widget'];
            if ($name === '' || isset($seen[$name])) {
                return false;
            }

            return $seen[$name] = true;
        }));
        foreach (array_diff($type->page->requiredWidgets(), array_keys($seen)) as $missing) {
            $blocks[] = ['type' => 'widget', 'props' => self::props('widget', ['widget' => $missing], $type)];
        }
        // Un bloc obligatoire est toujours affiche : une condition ne peut pas le cacher
        $required = $type->page->requiredWidgets();
        foreach ($blocks as &$block) {
            if ($block['type'] === 'widget' && in_array($block['props']['widget'], $required, true)) {
                $block['props']['show_if'] = '';
            }
        }

        return $blocks;
    }

    private static function props(string $blockType, array $raw, DocumentType $type): array
    {
        $fields = Blocks::fields($blockType, $type->kind);
        $defaults = Blocks::defaults($blockType);
        // Bloc du site : ses reglages propres, declares par la page, s'ajoutent aux reglages communs
        $widget = $blockType === 'widget' && is_string($raw['widget'] ?? null) ? $type->page?->widget($raw['widget']) : null;
        if ($widget !== null) {
            $fields = $widget['fields'] + $fields;
            $defaults = $widget['defaults'] + $defaults;
        }
        $props = [];
        foreach ($fields as $key => [, $fieldType, $options]) {
            $props[$key] = self::value($fieldType, $options ?? [], $raw[$key] ?? null, $defaults[$key] ?? null, $type, $props + $raw);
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
            'widget' => is_string($value) && $type->page?->widget($value) !== null ? $value : $default,
            'image' => is_string($value) && ($value === '' || preg_match(DocumentImages::NAME, $value)) ? $value : $default,
            'images' => is_array($value) ? array_slice(array_values(array_unique(array_filter($value, fn ($name) => is_string($name) && preg_match(DocumentImages::NAME, $name)))), 0, self::MAX_IMAGES) : $default,
            default => $default,
        };
    }

    private static function color(mixed $value, array $options, mixed $default): mixed
    {
        if (! is_string($value)) {
            return $default;
        }
        $value = strtolower(trim($value));
        // « muted » : texte discret (gris du theme sur une page, gris fixe ailleurs)
        $valid = preg_match('/^#[0-9a-f]{6}$/', $value) || $value === 'primary' || $value === 'muted'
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
