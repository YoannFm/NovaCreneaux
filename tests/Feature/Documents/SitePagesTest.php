<?php

namespace Tests\Feature\Documents;

use App\Documents\DocumentDesigns;
use App\Documents\DocumentTypes;
use App\Models\ActivityLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\CreatesStaff;
use Tests\TestCase;

class SitePagesTest extends TestCase
{
    use CreatesStaff, RefreshDatabase;

    private function save(string $key, callable $change): void
    {
        $type = app(DocumentTypes::class)->find($key);
        $design = $type->defaultDesign();
        $change($design);
        app(DocumentDesigns::class)->save($type, $design);
    }

    private function widget(array $design, string $name): int
    {
        return array_search($name, array_map(fn (array $block) => $block['props']['widget'] ?? null, $design['blocks']), true);
    }

    public function test_the_login_page_keeps_its_original_look_and_works(): void
    {
        $this->get(route('login'))->assertOk()
            ->assertSee('class="nc-document nc-page"', false)->assertSee('Connexion')->assertSee('Se souvenir de moi')
            ->assertSee('name="password"', false)->assertSee('Mot de passe oublié ?');
    }

    public function test_a_saved_page_is_shown_and_the_original_stays_reachable(): void
    {
        $this->save('page.login', function (array &$design) {
            $design['blocks'][2]['props']['html'] = 'Bienvenue au <u>CDI</u>';
            $form = $this->widget($design, 'login_form');
            $design['blocks'][$form]['props']['remember'] = false;
            $design['blocks'][$form]['props']['button'] = 'Entrer';
        });

        $this->get(route('login'))->assertSee('Bienvenue au <u>CDI</u>', false)->assertSee('Entrer')->assertDontSee('Se souvenir de moi');
        $this->get(route('login', ['origine' => 1]))->assertSee('Se souvenir de moi')->assertDontSee('Bienvenue au');
    }

    public function test_a_required_block_comes_back_and_a_duplicate_is_dropped(): void
    {
        $this->save('page.login', function (array &$design) {
            $form = $this->widget($design, 'login_form');
            $links = $this->widget($design, 'links');
            $design['blocks'][] = $design['blocks'][$links];
            unset($design['blocks'][$form]);
            $design['blocks'] = array_values($design['blocks']);
        });

        $saved = app(DocumentDesigns::class)->design(app(DocumentTypes::class)->find('page.login'));
        $widgets = array_values(array_filter(array_map(fn (array $block) => $block['props']['widget'] ?? null, $saved['blocks'])));
        $this->assertSame(['messages', 'social', 'sso', 'links', 'login_form'], $widgets, 'formulaire remis a la fin, liens en double retires');
        $this->get(route('login'))->assertSee('name="password"', false);
    }

    public function test_the_editor_previews_the_real_page_with_the_unsaved_design(): void
    {
        $type = app(DocumentTypes::class)->find('page.login');
        $design = $type->defaultDesign();
        $design['blocks'][2]['props']['html'] = 'Titre en cours';

        $html = $this->actingAs($this->admin())->postJson(route('admin.documents.preview', 'page.login'), ['design' => json_encode($design)])->assertOk()->json('html');

        $this->assertStringContainsString('<!DOCTYPE html>', $html, 'la page entiere, gabarit compris');
        $this->assertStringContainsString('Titre en cours', $html);
        $this->assertStringContainsString('data-required="1"', $html);
        $this->assertStringContainsString('class="nc-widget" inert', $html);
        $this->assertNull(\App\Models\DocumentDesign::find('page.login'), 'rien n\'est enregistre');
    }

    public function test_the_editor_preview_is_only_a_picture_in_both_modes(): void
    {
        $this->actingAs($this->admin());
        $design = json_encode(app(DocumentTypes::class)->find('page.login')->defaultDesign());

        foreach (['edit', 'final'] as $mode) {
            $html = $this->postJson(route('admin.documents.preview', 'page.login'), ['design' => $design, 'mode' => $mode])->assertOk()->json('html');
            $this->assertMatchesRegularExpression('#assets/documents/preview\.js"></script></body>#', $html, "liens et formulaires neutralises ({$mode})");
        }
        $this->get(route('admin.documents.edit', 'page.login'))->assertSee('data-canvas sandbox="allow-scripts allow-same-origin"', false);
    }

    public function test_every_site_page_opens_in_the_editor_with_its_required_blocks(): void
    {
        $this->actingAs($this->admin());
        $pages = array_filter(app(DocumentTypes::class)->ofKind('page'), fn ($type) => str_starts_with($type->key, 'page.'));
        $this->assertNotEmpty($pages);

        foreach ($pages as $type) {
            $html = $this->postJson(route('admin.documents.preview', $type->key), ['design' => json_encode($type->defaultDesign())])->assertOk()->json('html');
            $this->assertStringContainsString('class="nc-document nc-page"', $html, $type->key);
            foreach ($type->page->requiredWidgets() as $widget) {
                $this->assertStringContainsString('data-label="' . e($type->page->widget($widget)['label']) . '" data-required="1"', $html, "{$type->key} : {$widget}");
            }
        }
    }

    public function test_a_required_block_is_never_hidden_by_a_condition(): void
    {
        $this->save('page.login', function (array &$design) {
            $form = $this->widget($design, 'login_form');
            $design['blocks'][$form]['props']['show_if'] = 'site';
            $design['blocks'][$form]['props']['show_when'] = 'empty';
        });

        $this->get(route('login'))->assertSee('name="password"', false);
    }

    public function test_one_look_for_every_page_keeps_the_layout_of_each(): void
    {
        $login = app(DocumentTypes::class)->find('page.login');
        $design = $login->defaultDesign();
        $design['style']['page_font'] = 'georgia';
        $design['style']['page_width'] = 300;
        $this->actingAs($this->admin())->postJson(route('admin.documents.apply-style', 'page.login'), ['design' => json_encode($design)])->assertOk();

        $home = app(DocumentDesigns::class)->design(app(DocumentTypes::class)->find('page.home'))['style'];
        $this->assertSame(['georgia', 0], [$home['page_font'], $home['page_width']], 'police commune, largeur de l\'accueil gardee');
        $this->assertSame(420, app(DocumentDesigns::class)->design($login)['style']['page_width']);
        // Le journal compte des pages, pas des PDF
        $pages = count(app(DocumentTypes::class)->ofKind(\App\Documents\DocumentType::PAGE));
        $this->assertSame("{$pages} pages", ActivityLog::where('action', 'Style appliqué à tous les modèles')->sole()->context);
    }
}
