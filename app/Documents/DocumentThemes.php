<?php

namespace App\Documents;

use App\Models\DocumentTheme;
use App\Services\ActivityLogger;

/**
 * Themes : styles generaux prets a l'emploi (PRESETS) et ceux enregistres par l'administrateur. Un theme ne change que
 * le style (fond, carte, police, couleurs, page) : les blocs du document restent.
 */
final class DocumentThemes
{
    public const NAME_MAX = 80;
    public const MAX_SAVED = 50;

    /** id => [nom, style (complete par DocumentStyle::DEFAULTS)] */
    public const PRESETS = [
        'classique' => ['Classique', []],
        'epure' => ['Épuré', ['background' => '#ffffff', 'card_border_width' => 0, 'card_radius' => 0, 'font' => 'verdana', 'font_size' => 14]],
        'arrondi' => ['Moderne arrondi', ['background' => '#eef2f7', 'card_border_width' => 0, 'card_radius' => 18, 'font' => 'trebuchet', 'padding' => 32]],
        'contraste' => ['Contraste', ['background' => '#1f2933', 'card_border_width' => 0, 'card_radius' => 4, 'text_color' => '#111827']],
        'lettre' => ['Lettre', ['background' => '#f7f3ea', 'card_background' => '#fffdf8', 'card_border_color' => '#e8dfc9', 'card_radius' => 2,
            'font' => 'georgia', 'font_size' => 16, 'text_color' => '#3b3024']],
    ];

    /** @return list<array{id: string, name: string, style: array, saved: bool}> themes prets, puis ceux enregistres pour ce genre */
    public function all(string $kind): array
    {
        $themes = [];
        foreach (self::PRESETS as $id => [$name, $style]) {
            $themes[] = ['id' => $id, 'name' => $name, 'style' => $style + DocumentStyle::DEFAULTS, 'saved' => false];
        }
        foreach (DocumentTheme::where('kind', $kind)->orderBy('name')->get() as $theme) {
            $themes[] = ['id' => (string) $theme->id, 'name' => $theme->name, 'style' => $theme->style + DocumentStyle::DEFAULTS, 'saved' => true];
        }

        return $themes;
    }

    /** Enregistre le style d'un document sous un nom (le style est normalise comme celui d'un modele). */
    public function save(string $name, DocumentType $type, mixed $style): ?DocumentTheme
    {
        if (DocumentTheme::where('kind', $type->kind)->count() >= self::MAX_SAVED) {
            return null;
        }
        $theme = DocumentTheme::create(['name' => $name, 'kind' => $type->kind, 'style' => Design::normalize(['style' => $style], $type)['style']]);
        ActivityLogger::log('Thème de document enregistré', $name);

        return $theme;
    }

    public function delete(DocumentTheme $theme): void
    {
        $theme->delete();
        ActivityLogger::log('Thème de document supprimé', $theme->name);
    }
}
