<?php

namespace App\Documents;

use App\Support\Color;
use App\Support\Customization;
use App\Support\SiteLogo;
use App\Support\ThemeSettings;

/**
 * Transforme un modele (Design) et ses donnees en HTML : e-mail (tableaux et styles en ligne, que les messageries
 * respectent), page a imprimer en PDF, ou contenu d'une page du site (place dans le gabarit du site, couleurs du
 * theme clair ou sombre par defaut). Mode « edit » : chaque bloc est marque pour l'editeur et les variables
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
    /** Page du site : position de chaque bloc dans la carte (index => first, last), voir cardEdges() */
    private array $card = [];

    public function __construct(private DocumentImages $images) {}

    public function render(DocumentType $type, array $design, DocumentData $data, string $mode = self::FINAL): string
    {
        $this->type = $type;
        $this->style = $design['style'];
        $this->data = $data;
        $this->mode = $mode;
        $this->kind = $type->kind;
        $this->variables = $data->variables + GlobalVariables::values();

        // Contenu de chaque bloc d'abord : un bloc masque ou vide ne compte pas (ni pour l'espace, ni pour la carte)
        $contents = [];
        foreach ($design['blocks'] as $index => $block) {
            $content = $this->content($block['type'], $block['props']);
            if ($content !== null) {
                $contents[$index] = $content;
            }
        }
        $this->card = $type->kind === DocumentType::PAGE ? $this->cardEdges(array_intersect_key($design['blocks'], $contents)) : [];

        $blocks = '';
        foreach ($contents as $index => $content) {
            $blocks .= $this->block($index, $design['blocks'][$index]['type'], $design['blocks'][$index]['props'], $content);
        }

        return match ($type->kind) {
            DocumentType::MAIL => $this->mailPage($blocks, $this->subject($design, $data)),
            DocumentType::PDF => $this->pdfPage($blocks),
            DocumentType::PAGE => $this->sitePage($blocks),
        };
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

    /**
     * Contenu d'une page du site : largeur, police et couleur du texte ; le fond s'applique a toute la page. Sans
     * reglage, les couleurs sont celles du theme (variables du gabarit : --card-bg, --accent...).
     */
    private function sitePage(string $blocks): string
    {
        $s = $this->style;
        $css = 'width:100%;margin:0 auto;' . ($s['page_width'] > 0 ? "max-width:{$s['page_width']}px;" : '')
            . ($s['page_text'] !== '' ? "color:{$this->color($s['page_text'])};" : '')
            . ($s['page_font'] !== '' ? 'font-family:' . Blocks::fontStack($s['page_font']) . ';' : '');
        $background = $s['page_background'] !== '' ? '<style>body{background:' . $this->color($s['page_background']) . ' !important;}</style>' : '';

        // Grille de 12 colonnes : les blocs plus etroits se placent cote a cote sur ordinateur, l'un sous l'autre sur telephone
        $grid = '<style>.nc-page{display:grid;grid-template-columns:repeat(12,minmax(0,1fr));column-gap:1.5rem;align-items:start}'
            . '.nc-page>*{grid-column:1/-1;min-width:0}@media (min-width:768px){'
            . implode('', array_map(fn ($span) => ".nc-page>[data-span=\"{$span}\"]{grid-column:span {$span}}", array_keys(Blocks::SPANS))) . '}</style>';

        return $background . $this->backgroundImages($s) . $grid . $this->editorAssets() . '<div class="nc-document nc-page" style="' . $css . '">' . $blocks . '</div>';
    }

    /**
     * Images de fond d'une page, dans un calque fixe sous le contenu : une image fixe, ou qui defile avec la page, ou
     * plusieurs en diaporama (fondu en CSS, sans script ; une seule image si l'on a demande moins d'animations), sous un
     * voile de couleur qui garde le texte lisible.
     */
    private function backgroundImages(array $s): string
    {
        $urls = array_values(array_filter(array_map(fn (string $name) => $this->images->url($name), $s['page_bg_images'])));
        if ($urls === []) {
            return '';
        }
        $size = match ($s['page_bg_size']) {
            'contain' => 'background-size:contain;background-repeat:no-repeat;background-position:center;',
            'repeat' => 'background-repeat:repeat;',
            default => 'background-size:cover;background-repeat:no-repeat;background-position:center;',
        };
        $overlay = $s['page_bg_overlay'] !== '' && $s['page_bg_overlay_opacity'] > 0
            ? '<div style="position:absolute;inset:0;background:' . $this->color($s['page_bg_overlay']) . ';opacity:' . ($s['page_bg_overlay_opacity'] / 100) . ';"></div>' : '';
        // Defile avec la page : le calque couvre tout le document (corps de la page) au lieu de l'ecran
        $layer = $s['page_bg_mode'] === 'scroll' ? 'position:absolute;inset:0;' : 'position:fixed;inset:0;';
        $slides = $s['page_bg_mode'] === 'slideshow' ? $urls : [$urls[0]];
        $count = count($slides);
        $total = $count * $s['page_bg_interval'];
        $images = '';
        foreach ($slides as $i => $url) {
            $animation = $count > 1 ? 'opacity:0;animation:nc-slide ' . $total . 's linear ' . ($i * $s['page_bg_interval'] - $total) . 's infinite;' : '';
            $images .= '<div class="nc-page-slide" style="position:absolute;inset:0;background-image:url(\'' . e($url) . '\');' . $size . $animation . '"></div>';
        }
        // Fondu d'une seconde a l'entree et a la sortie de chaque image
        $fade = round(100 / $total, 2);
        $share = round(100 / $count, 2);
        $keyframes = $count > 1 ? '<style>@keyframes nc-slide{0%{opacity:0}' . $fade . '%{opacity:1}' . $share . '%{opacity:1}' . min(100, $share + $fade) . '%{opacity:0}100%{opacity:0}}'
            . '@media (prefers-reduced-motion:reduce){.nc-page-slide{animation:none !important;opacity:0 !important}.nc-page-slide:first-child{opacity:1 !important}}</style>' : '';
        $scroll = $s['page_bg_mode'] === 'scroll' ? '<style>html,body{position:relative;min-height:100%}</style>' : '';

        return $keyframes . $scroll . '<div class="nc-page-background" aria-hidden="true" style="' . $layer . 'z-index:-1;overflow:hidden;pointer-events:none;">' . $images . $overlay . '</div>';
    }

    /**
     * Blocs d'une page coches « dans la carte » : les blocs consecutifs forment une carte. Seuls les blocs affiches
     * comptent (un bloc masque ou vide ne coupe pas la carte).
     *
     * @return array<int, array{first: bool, last: bool}>
     */
    private function cardEdges(array $shown): array
    {
        $edges = [];
        $previous = null;
        foreach ($shown as $index => $block) {
            if ($block['props']['in_card']) {
                $edges[$index] = ['first' => $previous === null || ! $shown[$previous]['props']['in_card'], 'last' => true];
                if ($previous !== null && isset($edges[$previous])) {
                    $edges[$previous]['last'] = false;
                }
            }
            $previous = $index;
        }

        return $edges;
    }

    /** Enveloppe d'un bloc de page : marge sous le bloc, ou morceau de la carte (fond, bords, coins du haut et du bas). */
    private function pageBlockStyle(int $index, array $p): string
    {
        $edge = $this->card[$index] ?? null;
        // flow-root : la marge du contenu (formulaire...) reste dans le bloc, sans trou dans la carte
        if ($edge === null) {
            return "display:flow-root;margin-bottom:{$p['margin_bottom']}px;";
        }
        $s = $this->style;
        $pad = $s['page_card_padding'];
        $border = $s['page_card_border_width'] > 0 ? "{$s['page_card_border_width']}px solid {$this->color($s['page_card_border_color'])}" : 'none';
        $radius = $s['page_card_radius'];
        $background = $s['page_card_background'] !== '' ? $this->color($s['page_card_background']) : 'var(--card-bg, var(--bs-body-bg))';

        return "display:flow-root;background:{$background};border-left:{$border};border-right:{$border};padding:0 {$pad}px;"
            . ($edge['first'] ? "border-top:{$border};border-top-left-radius:{$radius}px;border-top-right-radius:{$radius}px;padding-top:{$pad}px;" : '')
            . ($edge['last'] ? "border-bottom:{$border};border-bottom-left-radius:{$radius}px;border-bottom-right-radius:{$radius}px;padding-bottom:{$pad}px;margin-bottom:{$p['margin_bottom']}px;"
                : "padding-bottom:{$p['margin_bottom']}px;");
    }

    /** Bloc du site : son HTML vient de la page (DocumentData::$widgets) ; dans l'editeur, il ne reagit pas aux clics. */
    private function widget(array $p): string
    {
        $render = $this->data->widgets[$p['widget']] ?? null;
        $widget = $this->type->page?->widget($p['widget']);
        $label = $widget['label'] ?? $p['widget'];
        // Ses textes peuvent porter des variables ({{ nom }}) : la vue du bloc les recoit remplacees (et les echappe)
        foreach ($widget['fields'] ?? [] as $key => [, $fieldType]) {
            if ($fieldType === 'text' && $this->mode === self::FINAL) {
                $p[$key] = RichText::fillPlain((string) $p[$key], $this->variables);
            }
        }
        if ($render === null) {
            return $this->mode === self::EDIT ? '<div class="nc-placeholder">' . e($label) . '</div>' : '';
        }

        // Un bloc qui n'a rien a montrer (aucun message, connexion par l'etablissement coupee) ne laisse pas d'espace
        $html = trim($render($p));
        if ($this->mode === self::EDIT) {
            return '<div class="nc-widget" inert>' . ($html !== '' ? $html : '<div class="nc-placeholder">' . e($label) . ' (rien à afficher pour l\'instant)</div>') . '</div>';
        }

        return $html;
    }

    private function textStyle(array $s): string
    {
        return 'font-family:' . Blocks::fontStack($s['font']) . ";font-size:{$s['font_size']}px;line-height:" . ($s['line_height'] / 100) . ";color:{$this->color($s['text_color'])};";
    }

    /** Contenu d'un bloc, ou null s'il n'est pas affiche (condition, ou rien a montrer). L'editeur montre tout. */
    private function content(string $type, array $p): ?string
    {
        if ($this->mode === self::FINAL && ! $this->visible($p)) {
            return null;
        }
        $content = match ($type) {
            'heading', 'text' => $this->rich($p['html'], 'html'),
            'button' => $this->button($p),
            'bar' => '<div style="height:' . $p['height'] . 'px;line-height:' . $p['height'] . 'px;font-size:1px;background:' . $this->color($p['bar_color']) . ';">&nbsp;</div>',
            'divider' => '<div style="border-top:' . $p['line_width'] . 'px ' . $p['line_style'] . ' ' . $this->color($p['line_color']) . ';font-size:1px;line-height:1px;">&nbsp;</div>',
            'spacer' => '<div style="height:' . $p['height'] . 'px;line-height:' . $p['height'] . 'px;font-size:1px;">&nbsp;</div>',
            'logo' => $this->logo($p),
            'image' => $this->image($p),
            'columns' => $this->columns($p),
            'details' => $this->details($p),
            'table' => $this->table($p),
            'page_break' => $this->mode === self::EDIT ? '<div class="nc-page-break">Saut de page</div>' : '<div style="page-break-after:always;"></div>',
            'widget' => $this->widget($p),
        };

        // Un bloc sans contenu (bouton sans adresse, liste sans donnees, logo absent) ne laisse pas d'espace vide
        return $content === '' && $this->mode === self::FINAL ? null : $content;
    }

    /** Bloc complet : son contenu dans sa mise en forme (marges, fond, bordure ; marque pour l'editeur). */
    private function block(int $index, string $type, array $p, string $content): string
    {
        // Retrait : le bloc (fond, bordure) s'ecarte des bords du document
        $inset = $p['margin_x'] < 0 ? $this->style['padding'] : $p['margin_x'];
        if ($this->kind === DocumentType::PAGE) {
            // Page du site : des div (le navigateur, pas une messagerie), sans largeur fixe pour le telephone
            // La largeur dans la grille est portee par l'element le plus exterieur (l'enveloppe de l'editeur s'il y en a une)
            $span = $this->mode === self::EDIT ? '' : ' data-span="' . $p['span'] . '"';
            $html = '<div' . $span . ' style="' . $this->pageBlockStyle($index, $p) . '"><div style="margin:0 ' . $inset . 'px;' . $this->cellStyle($type, $p) . '">' . $content . '</div></div>';
        } else {
            $cell = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:separate;width:100%;"><tr><td style="'
                . $this->cellStyle($type, $p) . '">' . $content . '</td></tr></table>';
            $html = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse;width:100%;margin:0 0 '
                . $p['margin_bottom'] . 'px;"><tr><td style="padding:0 ' . $inset . 'px;">' . $cell . '</td></tr></table>';
        }

        if ($this->mode !== self::EDIT) {
            return $html;
        }
        $condition = $p['show_if'] === '' ? '' : ' data-condition="' . e(($p['show_when'] === 'filled' ? 'Affiché si ' : 'Affiché si vide : ') . $p['show_if']) . '"';
        $widget = $type === 'widget' ? $this->type->page?->widget($p['widget']) : null;
        $extra = $widget === null ? '' : ' data-label="' . e($widget['label']) . '"' . ($widget['required'] ? ' data-required="1"' : '');

        $extra .= $this->kind === DocumentType::PAGE ? ' data-span="' . $p['span'] . '"' : '';

        return '<div class="nc-block" data-block="' . $index . '" data-type="' . $type . '"' . $condition . $extra . '>' . $html . '</div>';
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
        // Une page du site peut aussi viser une de ses pages (/reservations), jamais une autre adresse sans https
        $allowed = $this->kind === DocumentType::PAGE ? '#^(https?://|mailto:|/(?!/))#i' : '#^(https?://|mailto:)#i';
        if ($this->mode !== self::EDIT && ! preg_match($allowed, $url)) {
            return '';
        }
        $label = $this->mode === self::EDIT ? $p['label'] : RichText::fillPlain($p['label'], $this->variables);
        $background = $this->color($p['button_color']);
        // Couleur lisible : calculee sur la couleur reelle (l'accent du site quand le fond suit le theme)
        $text = $p['button_text_color'] === 'auto'
            ? Color::contrastText(str_starts_with($background, '#') ? $background : ThemeSettings::value(ThemeSettings::ACCENT))
            : $this->color($p['button_text_color']);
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

    /** Image envoyee dans l'editeur : adresse publique (e-mail, page) ou integree au fichier (PDF), lien facultatif. */
    private function image(array $p): string
    {
        $source = $p['image'] === '' ? null : ($this->kind === DocumentType::PDF ? $this->images->dataUri($p['image']) : $this->images->url($p['image']));
        if ($source === null) {
            return $this->mode === self::EDIT ? '<div class="nc-placeholder">Image : choisissez-la dans les réglages du bloc</div>' : '';
        }
        $width = $p['width'] > 0 ? 'width="' . $p['width'] . '" style="max-width:100%;height:auto;border:0;display:inline-block;"' : 'style="width:100%;height:auto;border:0;display:block;"';
        $html = '<img src="' . e($source) . '" alt="' . e(RichText::fillPlain($p['alt'], $this->variables)) . '" ' . $width . '>';
        $link = $this->mode === self::EDIT ? '' : trim(RichText::fillPlain($p['link'], $this->variables));
        $allowed = $this->kind === DocumentType::PAGE ? '#^(https?://|/(?!/))#i' : '#^https?://#i';

        return $link !== '' && preg_match($allowed, $link) ? '<a href="' . e($link) . '">' . $html . '</a>' : $html;
    }

    private function columns(array $p): string
    {
        $right = 100 - $p['split'];
        $half = (int) floor($p['gap'] / 2);
        if ($this->kind === DocumentType::PAGE) {
            // Les colonnes passent l'une sous l'autre quand la place manque (telephone)
            $column = fn (int $width, string $field) => '<div style="flex:1 1 calc(' . $width . '% - ' . $p['gap'] . 'px);min-width:240px;">' . $this->rich($p[$field], $field) . '</div>';

            return '<div style="display:flex;flex-wrap:wrap;gap:' . $p['gap'] . 'px;">' . $column($p['split'], 'left') . $column($right, 'right') . '</div>';
        }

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
        if ($value === 'muted') {
            return $this->kind === DocumentType::PAGE ? 'var(--text-muted, #6c757d)' : '#6b7280';
        }
        if ($value !== 'primary') {
            return $value === '' ? 'transparent' : $value;
        }
        if ($this->style['primary'] !== 'primary') {
            return $this->style['primary'];
        }

        // Page du site : l'accent du theme (Apparence), qui suit le clair et le sombre
        return $this->kind === DocumentType::PAGE ? 'var(--accent)' : Customization::mailColor();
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
