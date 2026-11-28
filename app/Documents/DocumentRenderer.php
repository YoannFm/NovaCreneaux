<?php

namespace App\Documents;

use App\Support\Color;
use App\Support\Customization;
use App\Support\SiteLogo;

/**
 * Transforme un modele (Design) et ses donnees en HTML : e-mail (tableaux et styles en ligne, que les messageries
 * respectent) ou page a imprimer en PDF. Mode « edit » : chaque bloc est marque pour l'editeur et les variables
 * restent ecrites `{{ cle }}` ; mode « final » : variables remplacees par leurs valeurs echappees.
 */
final class DocumentRenderer
{
    public const FINAL = 'final';
    public const EDIT = 'edit';
    private const PARAGRAPH = 'margin:0 0 10px;';

    private DocumentType $type;
    private array $style;
    private array $variables;
    private DocumentData $data;
    private string $mode;
    private string $kind;

    public function render(DocumentType $type, array $design, DocumentData $data, string $mode = self::FINAL): string
    {
        $this->type = $type;
        $this->style = $design['style'];
        $this->data = $data;
        $this->mode = $mode;
        $this->kind = $type->kind;
        $this->variables = $data->variables + GlobalVariables::values();

        $blocks = '';
        foreach ($design['blocks'] as $index => $block) {
            $blocks .= $this->block($index, $block['type'], $block['props']);
        }

        return $type->kind === DocumentType::MAIL ? $this->mailPage($blocks, $this->subject($design, $data)) : $this->pdfPage($blocks);
    }

    /** Objet d'un e-mail, variables remplacees. */
    public function subject(array $design, DocumentData $data): string
    {
        return RichText::plain(RichText::fillPlain((string) ($design['subject'] ?? ''), $data->variables + GlobalVariables::values()), Design::SUBJECT_MAX);
    }

    private function mailPage(string $blocks, string $title): string
    {
        $s = $this->style;
        $body = "margin:0;padding:24px 12px;background:{$this->color($s['background'])};" . $this->textStyle($s);
        $card = "max-width:{$s['width']}px;margin:0 auto;background:{$this->color($s['card_background'])};border-radius:{$s['card_radius']}px;overflow:hidden;"
            . ($s['card_border_width'] > 0 ? "border:{$s['card_border_width']}px solid {$this->color($s['card_border_color'])};" : '');

        return '<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
            . '<title>' . e($title) . '</title>' . $this->editorAssets() . '</head>'
            . "<body style=\"{$body}\"><div style=\"{$card}\" class=\"nc-document\">{$blocks}</div></body></html>";
    }

    /** Dimensions des formats de page (mm), en portrait */
    private const PAPER_SIZES = ['A4' => [210, 297], 'A3' => [297, 420], 'A5' => [148, 210], 'letter' => [216, 279]];

    /**
     * Page a imprimer. Le pied de page (texte et numero de page) est fixe en bas de chaque page : place avant le contenu,
     * directement dans le corps, dompdf le repete sur chaque page. Sur un ecran (editeur,
     * apercu), la page est dessinee comme une feuille ; dompdf, regle sur le media « print », ignore ces styles.
     */
    private function pdfPage(string $blocks): string
    {
        $s = $this->style;
        [$width] = self::PAPER_SIZES[$s['paper']];
        if ($s['orientation'] === 'landscape') {
            $width = self::PAPER_SIZES[$s['paper']][1];
        }
        $margin = $s['page_margin'];
        $footer = $this->pdfFooter($s);
        $css = "@page { size: {$s['paper']} {$s['orientation']}; margin: {$margin}mm {$margin}mm " . ($footer === '' ? $margin : $margin + 8) . "mm {$margin}mm; }"
            . ' body { margin: 0; background: ' . $this->color($s['card_background']) . '; ' . $this->textStyle($s) . ' }'
            . ' table { border-collapse: collapse; } thead { display: table-header-group; } tr { page-break-inside: avoid; }'
            . ' .nc-footer { position: fixed; left: 0; right: 0; bottom: -8mm; font-size: 8pt; color: #6b7280; }'
            . ' .nc-page-number { float: right; } .nc-page-number:after { content: "Page " counter(page); }'
            . ' @media screen { body { background: #d1d5db; padding: 24px 12px; display: flex; flex-direction: column; }'
            . " .nc-sheet { box-sizing: border-box; width: {$width}mm; max-width: 100%; min-height: 200mm; margin: 0 auto; padding: {$margin}mm;"
            . ' background: ' . $this->color($s['card_background']) . '; box-shadow: 0 2px 10px rgba(0,0,0,.18); }'
            . " .nc-footer { order: 2; position: static; box-sizing: border-box; width: {$width}mm; max-width: 100%; margin: 0 auto;"
            . ' padding: 4px ' . $margin . 'mm 8px; background: ' . $this->color($s['card_background']) . '; border-top: 1px dashed #d1d5db; }'
            . ' .nc-page-number:after { content: "Page 1"; } }';

        return '<!DOCTYPE html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><style>' . $css . '</style>'
            . $this->editorAssets() . '</head><body>' . $footer . '<div class="nc-sheet"><div class="nc-document">' . $blocks . '</div></div></body></html>';
    }

    /** Pied de chaque page : texte du style (variables remplacees) et numero de page. */
    private function pdfFooter(array $s): string
    {
        $text = $this->mode === self::EDIT ? $s['footer'] : RichText::fillPlain($s['footer'], $this->variables);
        if (trim($text) === '' && ! $s['page_numbers']) {
            return '';
        }

        return '<div class="nc-footer">' . ($s['page_numbers'] ? '<span class="nc-page-number"></span>' : '') . e($text) . '</div>';
    }

    private function textStyle(array $s): string
    {
        return 'font-family:' . Blocks::fontStack($s['font']) . ";font-size:{$s['font_size']}px;line-height:" . ($s['line_height'] / 100) . ";color:{$this->color($s['text_color'])};";
    }

    private function block(int $index, string $type, array $p): string
    {
        $hidden = ! $this->visible($p);
        if ($hidden && $this->mode === self::FINAL) {
            return '';
        }
        $content = match ($type) {
            'heading', 'text' => $this->rich($p['html'], 'html'),
            'button' => $this->button($p),
            'bar' => '<div style="height:' . $p['height'] . 'px;line-height:' . $p['height'] . 'px;font-size:1px;background:' . $this->color($p['bar_color']) . ';">&nbsp;</div>',
            'divider' => '<div style="border-top:' . $p['line_width'] . 'px ' . $p['line_style'] . ' ' . $this->color($p['line_color']) . ';font-size:1px;line-height:1px;">&nbsp;</div>',
            'spacer' => '<div style="height:' . $p['height'] . 'px;line-height:' . $p['height'] . 'px;font-size:1px;">&nbsp;</div>',
            'logo' => $this->logo($p),
            'columns' => $this->columns($p),
            'details' => $this->details($p),
            'table' => $this->table($p),
            'page_break' => $this->mode === self::EDIT ? '<div class="nc-page-break">Saut de page</div>' : '<div style="page-break-after:always;"></div>',
        };
        // Un bloc sans contenu (bouton sans adresse, liste sans donnees, logo absent) ne laisse pas d'espace vide
        if ($content === '' && $this->mode === self::FINAL) {
            return '';
        }

        $cell = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:separate;width:100%;"><tr><td style="'
            . $this->cellStyle($type, $p) . '">' . $content . '</td></tr></table>';
        // Retrait : le bloc (fond, bordure) s'ecarte des bords du document
        $inset = $p['margin_x'] < 0 ? $this->style['padding'] : $p['margin_x'];
        $html = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;width:100%;margin:0 0 '
            . $p['margin_bottom'] . 'px;"><tr><td style="padding:0 ' . $inset . 'px;">' . $cell . '</td></tr></table>';

        if ($this->mode !== self::EDIT) {
            return $html;
        }
        $condition = $p['show_if'] === '' ? '' : ' data-condition="' . e(($p['show_when'] === 'filled' ? 'Affiché si ' : 'Affiché si vide : ') . $p['show_if']) . '"';

        return '<div class="nc-block" data-block="' . $index . '" data-type="' . $type . '"' . $condition . '>' . $html . '</div>';
    }

    private function visible(array $p): bool
    {
        if ($p['show_if'] === '') {
            return true;
        }
        $filled = trim((string) ($this->variables[$p['show_if']] ?? '')) !== '';

        return $p['show_when'] === 'filled' ? $filled : ! $filled;
    }

    /** Style de la cellule qui porte le bloc : marges, fond, bordure, arrondi, texte. */
    private function cellStyle(string $type, array $p): string
    {
        $px = $p['padding_x'] < 0 ? ($type === 'bar' ? 0 : $this->style['padding']) : $p['padding_x'];
        $css = "padding:{$p['padding_top']}px {$px}px {$p['padding_bottom']}px {$px}px;text-align:{$p['align']};";
        $css .= $p['background'] !== '' ? "background:{$this->color($p['background'])};" : '';
        if ($p['border_width'] > 0) {
            $border = "{$p['border_width']}px {$p['border_style']} {$this->color($p['border_color'])}";
            $css .= match ($p['border_sides']) {
                'top' => "border-top:{$border};",
                'bottom' => "border-bottom:{$border};",
                'topbottom' => "border-top:{$border};border-bottom:{$border};",
                'left' => "border-left:{$border};",
                default => "border:{$border};",
            };
        }
        $css .= $p['radius'] > 0 ? "border-radius:{$p['radius']}px;" : '';
        $css .= $p['color'] !== '' ? "color:{$this->color($p['color'])};" : '';
        $css .= $p['font'] !== '' ? 'font-family:' . Blocks::fontStack($p['font']) . ';' : '';
        $css .= $p['font_size'] > 0 ? "font-size:{$p['font_size']}px;" : '';
        $css .= $p['font_weight'] === 'bold' ? 'font-weight:bold;' : '';
        $css .= $p['italic'] ? 'font-style:italic;' : '';
        $css .= $p['uppercase'] ? 'text-transform:uppercase;' : '';
        $css .= $p['letter_spacing'] > 0 ? "letter-spacing:{$p['letter_spacing']}px;" : '';
        $css .= $p['line_height'] > 0 ? 'line-height:' . ($p['line_height'] / 100) . ';' : '';

        return $css;
    }

    /** Texte mis en forme : nettoye, variables remplacees (ou laissees pour l'editeur), paragraphes sans marge du navigateur. */
    private function rich(string $html, string $field): string
    {
        $html = RichText::clean($html);
        // Editeur : le texte reste tel qu'il est enregistre (la feuille de l'editeur donne marges et couleur des liens)
        if ($this->mode === self::EDIT) {
            return '<div data-field="' . $field . '">' . $html . '</div>';
        }
        // Un paragraphe vide une fois les variables remplacees (signature absente...) disparait
        $html = preg_replace('#<p[^>]*>\s*(<br\s*/?>)?\s*</p>#', '', RichText::fill($html, $this->variables));
        // Marge reguliere des paragraphes : celle des messageries varie
        $html = preg_replace(['/<p style="/', '/<p>/'], ['<p style="' . self::PARAGRAPH, '<p style="' . self::PARAGRAPH . '">'], $html);

        return str_replace('<a ', '<a style="color:' . $this->color($this->style['link_color']) . ';" ', $html);
    }

    private function button(array $p): string
    {
        $url = $this->mode === self::EDIT ? '#' : trim(RichText::fillPlain($p['url'], $this->variables));
        if ($this->mode !== self::EDIT && ! preg_match('#^(https?://|mailto:)#i', $url)) {
            return '';
        }
        $label = $this->mode === self::EDIT ? $p['label'] : RichText::fillPlain($p['label'], $this->variables);
        $background = $this->color($p['button_color']);
        $text = $p['button_text_color'] === 'auto' ? Color::contrastText($background) : $this->color($p['button_text_color']);
        $css = "background:{$background};color:{$text};text-decoration:none;font-weight:bold;padding:{$p['button_padding']}px 22px;"
            . "border-radius:{$p['button_radius']}px;display:" . ($p['full_width'] ? 'block' : 'inline-block') . ';text-align:center;';

        return '<a href="' . e($url) . '" style="' . $css . '">' . e($label) . '</a>';
    }

    private function logo(array $p): string
    {
        $source = $this->kind === DocumentType::PDF ? SiteLogo::dataUri() : SiteLogo::url();
        if ($source === null) {
            return $this->mode === self::EDIT ? '<div class="nc-placeholder">Logo du site (Paramètres > Général)</div>' : '';
        }

        return '<img src="' . e($source) . '" alt="' . e($this->variables['site'] ?? '') . '" width="' . $p['width'] . '" style="max-width:100%;height:auto;border:0;">';
    }

    private function columns(array $p): string
    {
        $right = 100 - $p['split'];
        $half = (int) floor($p['gap'] / 2);

        return '<table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>'
            . '<td width="' . $p['split'] . '%" style="vertical-align:top;padding-right:' . $half . 'px;">' . $this->rich($p['left'], 'left') . '</td>'
            . '<td width="' . $right . '%" style="vertical-align:top;padding-left:' . $half . 'px;">' . $this->rich($p['right'], 'right') . '</td>'
            . '</tr></table>';
    }

    private function details(array $p): string
    {
        $rows = $this->data->datasets[$p['dataset']] ?? [];
        if ($rows === []) {
            return $this->mode === self::EDIT ? '<div class="nc-placeholder">Liste de détails : choisissez les données dans les réglages</div>' : '';
        }
        $html = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;width:100%;">';
        foreach (array_values($rows) as $i => $row) {
            $line = $p['line_color'] !== '' && $i < count($rows) - 1 ? 'border-bottom:1px solid ' . $this->color($p['line_color']) . ';' : '';
            $html .= '<tr><td style="padding:8px 0;' . $line . 'color:' . $this->color($p['label_color']) . ';width:' . $p['label_width'] . '%;vertical-align:top;">' . e($row['label']) . '</td>'
                . '<td style="padding:8px 0;' . $line . 'vertical-align:top;">' . ($p['bold_values'] ? '<strong>' . e($row['value']) . '</strong>' : e($row['value'])) . '</td></tr>';
        }

        return $html . '</table>';
    }

    private function table(array $p): string
    {
        $dataset = $this->data->datasets[$p['dataset']] ?? null;
        $columns = $p['columns'];
        if ($dataset === null || $columns === []) {
            return $this->mode === self::EDIT ? '<div class="nc-placeholder">Tableau : choisissez les données et les colonnes dans les réglages</div>' : '';
        }
        $labels = $this->type->datasets()[$p['dataset']]['columns'] ?? [];
        $cell = "padding:{$p['cell_padding']}px;";
        $line = $p['line_color'] !== '' ? $this->color($p['line_color']) : null;
        $border = $line ? ($p['grid'] ? "border:1px solid {$line};" : "border-bottom:1px solid {$line};") : '';
        $head = "{$cell}{$border}text-align:left;color:{$this->color($p['header_color'])};font-size:0.85em;"
            . ($p['header_background'] !== '' ? "background:{$this->color($p['header_background'])};" : '')
            . ($p['header_uppercase'] ? 'text-transform:uppercase;' : '');

        $html = '';
        foreach ($dataset['groups'] as $g => $group) {
            // Saut de page avant le groupe : sur son titre, ou sur son tableau quand les titres sont masques
            $break = $this->kind === DocumentType::PDF && ($group['page_break'] ?? false) && $g > 0 ? 'page-break-before:always;' : '';
            if ($p['group_titles'] && ($group['title'] ?? null)) {
                $html .= '<div style="' . $break . 'margin:' . ($g > 0 ? 14 : 0) . 'px 0 6px;font-weight:bold;color:' . $this->color($p['group_color']) . ';">'
                    . e($group['title']) . (($group['subtitle'] ?? null) ? ' <span style="font-weight:normal;color:#6b7280;font-size:0.9em;">' . e($group['subtitle']) . '</span>' : '') . '</div>';
                $break = '';
            }
            $html .= '<table width="100%" cellpadding="0" cellspacing="0" style="' . $break . 'border-collapse:collapse;width:100%;"><thead><tr>';
            foreach ($columns as $column) {
                $html .= '<th style="' . $head . '">' . e($labels[$column] ?? $column) . '</th>';
            }
            $html .= ($p['check_column'] ? '<th style="' . $head . 'width:8%;text-align:center;">Présent</th>' : '')
                . ($p['signature_column'] ? '<th style="' . $head . 'width:22%;">Signature</th>' : '') . '</tr></thead><tbody>';
            foreach (array_values($group['rows']) as $r => $row) {
                $zebra = $p['zebra'] !== '' && $r % 2 === 1 ? "background:{$this->color($p['zebra'])};" : '';
                $html .= '<tr>';
                foreach ($columns as $column) {
                    // Couleur d'une cellule donnee par les donnees (statut d'une presence...) : en gras, #rrggbb seulement
                    $tint = $row['_colors'][$column] ?? null;
                    $tint = is_string($tint) && preg_match('/^#[0-9a-f]{6}$/i', $tint) ? "color:{$tint};font-weight:bold;" : '';
                    $html .= '<td style="' . $cell . $border . $zebra . $tint . 'vertical-align:top;">' . e((string) ($row[$column] ?? '')) . '</td>';
                }
                $html .= ($p['check_column'] ? '<td style="' . $cell . $border . $zebra . 'text-align:center;font-family:\'DejaVu Sans\',sans-serif;">&#9744;</td>' : '')
                    . ($p['signature_column'] ? '<td style="' . $cell . $border . $zebra . '">&nbsp;</td>' : '') . '</tr>';
            }
            if ($group['rows'] === []) {
                $html .= '<tr><td colspan="' . (count($columns) + (int) $p['check_column'] + (int) $p['signature_column']) . '" style="' . $cell . 'color:#6b7280;font-style:italic;">Aucune ligne.</td></tr>';
            }
            $html .= '</tbody></table>';
        }

        return $html;
    }

    /** Couleur d'un reglage : #rrggbb, ou « primary » = couleur principale du document (par defaut celle des e-mails du site). */
    private function color(string $value): string
    {
        if ($value !== 'primary') {
            return $value === '' ? 'transparent' : $value;
        }

        return $this->style['primary'] === 'primary' ? Customization::mailColor() : $this->style['primary'];
    }

    /** Feuille de style et script de l'editeur, seulement en mode edition. */
    private function editorAssets(): string
    {
        if ($this->mode !== self::EDIT) {
            return '';
        }

        return '<style>.nc-document [data-field] p{' . self::PARAGRAPH . '}.nc-document [data-field] a{color:' . $this->color($this->style['link_color']) . ';}</style>'
            . '<link rel="stylesheet" href="' . e(asset('assets/documents/canvas.css')) . '">'
            . '<script src="' . e(asset('vendor/sortablejs/Sortable.min.js')) . '"></script>'
            . '<script src="' . e(asset('assets/documents/canvas.js')) . '" defer></script>';
    }
}
