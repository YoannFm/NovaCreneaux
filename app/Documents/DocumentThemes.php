<?php

namespace App\Documents;

use App\Models\DocumentTheme;
use App\Services\ActivityLogger;

/**
 * Themes : apparences pretes a l'emploi (PRESETS) et celles enregistrees par l'administrateur. Un theme ne change que
 * l'apparence (fond, carte, police, couleurs) : les blocs du document et les reglages de page d'un PDF restent.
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
        $base = DocumentStyle::look(DocumentStyle::defaults($kind), $kind);
        // Les themes prets dessinent un e-mail ou un PDF : une page suit d'abord le theme du site
        foreach ($kind === DocumentType::PAGE ? [] : self::PRESETS as $id => [$name, $style]) {
            $themes[] = ['id' => $id, 'name' => $name, 'style' => $style + $base, 'saved' => false];
        }
        foreach (DocumentTheme::where('kind', $kind)->orderBy('name')->get() as $theme) {
            $themes[] = ['id' => (string) $theme->id, 'name' => $theme->name, 'style' => DocumentStyle::look($theme->style, $kind) + $base, 'saved' => true];
        }

        return $themes;
    }

    /** Enregistre le style d'un document sous un nom (le style est normalise comme celui d'un modele). */
    public function save(string $name, DocumentType $type, mixed $style): ?DocumentTheme
    {
        if (DocumentTheme::where('kind', $type->kind)->count() >= self::MAX_SAVED) {
            return null;
        }
        $look = DocumentStyle::look(Design::normalize(['style' => $style], $type)['style'], $type->kind);
        $theme = DocumentTheme::create(['name' => $name, 'kind' => $type->kind, 'style' => $look]);
        ActivityLogger::log('Thème de document enregistré', $name);

        return $theme;
    }

    public function delete(DocumentTheme $theme): void
    {
        $theme->delete();
        ActivityLogger::log('Thème de document supprimé', $theme->name);
    }
}
