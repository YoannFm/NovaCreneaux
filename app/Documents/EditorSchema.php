<?php

namespace App\Documents;

use App\Support\Customization;
use App\Support\ThemeSettings;

/** Ce que l'editeur visuel doit savoir d'un document : blocs permis et leurs reglages, style, variables, donnees. */
final class EditorSchema
{
    public static function for(DocumentType $type): array
    {
        $blocks = [];
        foreach (Blocks::TYPES as $key => $block) {
            if (in_array($type->kind, $block['kinds'], true)) {
                $blocks[$key] = ['label' => $block['label'], 'icon' => $block['icon'], 'defaults' => Blocks::defaults($key), 'fields' => self::fields(Blocks::fields($key, $type->kind), 'Contenu')];
            }
        }

        return [
            'kind' => $type->kind,
            'blocks' => $blocks,
            'style' => self::fields(DocumentStyle::fields($type->kind), 'Document'),
            'fonts' => array_map(fn (array $font) => $font[0], Blocks::FONTS),
            'variables' => array_map(fn (array $variable) => $variable[0], $type->allVariables()),
            'datasets' => $type->datasets(),
            'primary' => $type->kind === DocumentType::PAGE ? ThemeSettings::value(ThemeSettings::ACCENT) : Customization::mailColor(),
            'widgets' => self::widgets($type),
        ];
    }

    /** Blocs du site d'une page : libelle, icone, obligatoire ou non, reglages propres et valeurs par defaut. */
    private static function widgets(DocumentType $type): array
    {
        $widgets = [];
        foreach (array_keys($type->page?->widgets ?? []) as $name) {
            $widget = $type->page->widget($name);
            $widgets[$name] = ['label' => $widget['label'], 'icon' => $widget['icon'], 'required' => (bool) $widget['required'],
                'fields' => self::fields($widget['fields'], 'Contenu'), 'defaults' => $widget['defaults'] + Blocks::defaults('widget') + ['widget' => $name]];
        }

        return $widgets;
    }

    /** @return list<array{key: string, label: string, type: string, options: array, group: string}> $group : celui des champs qui n'en ont pas */
    private static function fields(array $fields, string $group): array
    {
        $list = [];
        foreach ($fields as $key => $field) {
            [$label, $fieldType, $options] = $field;
            // Groupe : 4e element (blocs) ou 5e (style du document, dont le 4e est la liste des genres)
            $own = is_string($field[3] ?? null) ? $field[3] : (is_string($field[4] ?? null) ? $field[4] : $group);
            $list[] = ['key' => $key, 'label' => $label, 'type' => $fieldType, 'options' => $options, 'group' => $own];
        }

        return $list;
    }
}
