<?php

namespace Tests\Feature\Admin;

use App\Services\SettingService;
use App\Support\AdminFooter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Tests\Support\CreatesStaff;
use Tests\TestCase;

/** Pied de page configurable de l'administration (Parametres > Pied de page, administrateurs seulement). */
class AdminFooterTest extends TestCase
{
    use CreatesStaff, RefreshDatabase;

    private function store(array $items): void
    {
        app(SettingService::class)->set(AdminFooter::SETTING, json_encode($items));
        Cache::flush();
    }

    // --- Page de reglages --------------------------------------------------

    public function test_an_admin_opens_the_footer_settings_with_existing_rows(): void
    {
        $this->store([
            ['type' => 'text', 'text' => 'Contact', 'color' => '#2e7d32', 'bold' => true],
            ['type' => 'link', 'text' => 'Aide', 'url' => 'https://aide.exemple.fr', 'align' => 'right'],
        ]);
        $this->actingAs($this->admin());

        $this->get(route('admin.settings.footer'))->assertOk()
            ->assertSee('Pied de page')
            ->assertSee('Contact')
            ->assertSee('https://aide.exemple.fr');
    }

    // --- Rendu dans le pied de page ---------------------------------------

    public function test_the_copyright_line_shows_even_without_configured_items(): void
    {
        $this->actingAs($this->admin());
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('NovaCreneaux');
    }

    public function test_a_text_item_is_rendered_in_the_admin_footer(): void
    {
        $this->store([['type' => 'text', 'text' => 'Service informatique - poste 4512', 'align' => 'left']]);
        $this->actingAs($this->admin());
        $this->get(route('admin.dashboard'))->assertOk()->assertSee('Service informatique - poste 4512');
    }

    public function test_a_link_item_is_rendered_with_its_safe_address(): void
    {
        $this->store([['type' => 'link', 'text' => 'Assistance', 'url' => 'https://aide.exemple.fr']]);
        $this->actingAs($this->admin());
        $this->get(route('admin.dashboard'))->assertOk()
            ->assertSee('Assistance')
            ->assertSee('https://aide.exemple.fr');
    }

    public function test_an_empty_text_item_leaves_nothing(): void
    {
        $this->store([['type' => 'text', 'text' => '']]);
        $this->assertSame([], AdminFooter::visibleItems());
    }

    public function test_a_link_without_address_is_not_shown(): void
    {
        $this->store([['type' => 'link', 'text' => 'Sans adresse', 'url' => '']]);
        $this->assertSame([], AdminFooter::visibleItems());
    }

    // --- Enregistrement ----------------------------------------------------

    public function test_an_admin_saves_items_and_they_are_normalized(): void
    {
        $this->actingAs($this->admin());

        $this->post(route('admin.settings.footer.update'), [
            'items' => [
                ['type' => 'text', 'text' => 'Bonjour', 'color' => '#AABBCC', 'align' => 'right', 'bold' => '1', 'size' => 'lg'],
                ['type' => 'link', 'text' => 'Aide', 'url' => 'https://aide.exemple.fr', 'align' => 'center'],
            ],
        ])->assertRedirect()->assertSessionHasNoErrors();

        $items = AdminFooter::items();
        $this->assertCount(2, $items);
        $this->assertSame('text', $items[0]['type']);
        $this->assertSame('#aabbcc', $items[0]['color']);
        $this->assertSame('right', $items[0]['align']);
        $this->assertTrue($items[0]['bold']);
        $this->assertFalse($items[0]['italic']);
        $this->assertSame('lg', $items[0]['size']);
        $this->assertSame('https://aide.exemple.fr', $items[1]['url']);
    }

    public function test_an_unchecked_formatting_flag_is_false(): void
    {
        $this->actingAs($this->admin());
        $this->post(route('admin.settings.footer.update'), [
            'items' => [['type' => 'text', 'text' => 'Simple']],
        ])->assertSessionHasNoErrors();

        $this->assertFalse(AdminFooter::items()[0]['bold']);
        $this->assertFalse(AdminFooter::items()[0]['italic']);
    }

    public function test_a_link_with_an_unsafe_address_is_refused(): void
    {
        $this->actingAs($this->admin());
        $this->post(route('admin.settings.footer.update'), [
            'items' => [['type' => 'link', 'text' => 'Mauvais', 'url' => 'javascript:alert(1)']],
        ])->assertSessionHasErrors('items.0.url');

        $this->assertSame([], AdminFooter::items());
    }

    public function test_an_item_without_text_is_refused(): void
    {
        $this->actingAs($this->admin());
        $this->post(route('admin.settings.footer.update'), [
            'items' => [['type' => 'text', 'text' => '']],
        ])->assertSessionHasErrors('items.0.text');
    }

    public function test_saving_an_empty_list_keeps_only_the_copyright_line(): void
    {
        $this->store([['type' => 'text', 'text' => 'À retirer']]);
        $this->actingAs($this->admin());

        $this->post(route('admin.settings.footer.update'), [])->assertSessionHasNoErrors();

        $this->assertSame([], AdminFooter::items());
    }

    // --- Normalisation (defense en profondeur) ----------------------------

    public function test_normalize_caps_the_number_of_items(): void
    {
        $many = array_fill(0, AdminFooter::MAX_ITEMS + 5, ['type' => 'text', 'text' => 'x']);
        $this->assertCount(AdminFooter::MAX_ITEMS, AdminFooter::normalize($many));
    }

    public function test_normalize_rejects_a_broken_color_and_unknown_values(): void
    {
        $items = AdminFooter::normalize([
            ['type' => 'bidon', 'text' => 'A', 'color' => 'rouge', 'align' => 'haut', 'size' => 'enorme'],
        ]);

        $this->assertSame('text', $items[0]['type']);
        $this->assertSame('', $items[0]['color']);
        $this->assertSame('center', $items[0]['align']);
        $this->assertSame('md', $items[0]['size']);
    }

    public function test_normalize_drops_the_url_of_a_text_item(): void
    {
        $items = AdminFooter::normalize([
            ['type' => 'text', 'text' => 'A', 'url' => 'https://exemple.fr'],
        ]);

        $this->assertSame('', $items[0]['url']);
    }

    // --- Acces -------------------------------------------------------------

    public function test_a_student_cannot_open_the_footer_settings(): void
    {
        $this->actingAs($this->student());
        $this->get(route('admin.settings.footer'))->assertRedirect();
    }

    public function test_delegated_staff_cannot_open_the_footer_settings(): void
    {
        $this->actingAs($this->staff([\App\Support\Permission::RESOURCES]));
        $this->get(route('admin.settings.footer'))->assertRedirect();
    }
}
