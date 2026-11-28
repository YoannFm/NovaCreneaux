<?php

namespace App\Documents;

use App\Support\Customization;

/** Ce que l'editeur visuel doit savoir d'un document : blocs permis et leurs reglages, style, variables, donnees. */
final class EditorSchema
{
    public static function for(DocumentType $type): array
    {
        $blocks = [];
        foreach (Blocks::TYPES as $key => $block) {
            if (in_array($type->kind, $block['kinds'], true)) {
                $blocks[$key] = ['label' => $block['label'], 'icon' => $block['icon'], 'defaults' => Blocks::defaults($key), 'fields' => self::fields(Blocks::fields($key), 'Contenu')];
            }
        }

        return [
            'kind' => $type->kind,
            'blocks' => $blocks,
            'style' => self::fields(DocumentStyle::fields($type->kind), 'Document'),
            'fonts' => array_map(fn (array $font) => $font[0], Blocks::FONTS),
            'variables' => array_map(fn (array $variable) => $variable[0], $type->allVariables()),
            'datasets' => $type->datasets(),
            'primary' => Customization::mailColor(),
        ];
    }

    /** @return list<array{key: string, label: string, type: string, options: array, group: string}> $group : celui des champs qui n'en ont pas */
    private static function fields(array $fields, string $group): array
    {
        $list = [];
        foreach ($fields as $key => $field) {
            [$label, $fieldType, $options] = $field;
            $list[] = ['key' => $key, 'label' => $label, 'type' => $fieldType, 'options' => $options, 'group' => is_string($field[3] ?? null) ? $field[3] : $group];
        }

        return $list;
    }
}
