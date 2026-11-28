<?php

namespace Tests\Feature\Documents;

use App\Documents\DocumentDesigns;
use App\Documents\DocumentTypes;
use App\Mail\DocumentPreviewMail;
use App\Mail\TestMail;
use App\Models\DocumentDesign;
use App\Models\DocumentTheme;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\Support\CreatesStaff;
use Tests\TestCase;

class DocumentEditorTest extends TestCase
{
    use CreatesStaff, RefreshDatabase;

    private const KEY = 'mail.reservation_confirmed';

    private function design(): array
    {
        return app(DocumentTypes::class)->find(self::KEY)->defaultDesign();
    }

    public function test_only_administrators_open_the_templates(): void
    {
        $this->actingAs($this->student())->get(route('admin.documents.index'))->assertRedirect();
        $this->actingAs($this->staff(['reservations']))->get(route('admin.documents.edit', self::KEY))->assertRedirect();

        $this->actingAs($this->admin())->get(route('admin.documents.index'))->assertOk()->assertSee('Réservation confirmée')->assertSee('Code de vérification');
        $this->get(route('admin.documents.edit', self::KEY))->assertOk()->assertSee('document-editor-config', false)->assertSee('assets/documents/editor.js', false);
        $this->get(route('admin.documents.edit', 'mail.inconnu'))->assertNotFound();
    }

    public function test_the_preview_renders_the_canvas_and_the_final_document(): void
    {
        $this->actingAs($this->admin());
        $design = json_encode($this->design());

        $edit = $this->postJson(route('admin.documents.preview', self::KEY), ['design' => $design])->assertOk()->json('html');
        $this->assertStringContainsString('class="nc-block"', $edit);
        $this->assertStringContainsString('{{ eleve }}', $edit, 'le canevas garde les variables');
        $this->assertStringContainsString('assets/documents/canvas.js', $edit);

        $final = $this->postJson(route('admin.documents.preview', self::KEY), ['design' => $design, 'mode' => 'final'])->assertOk()->json('html');
        $this->assertStringContainsString('Léa Dubois', $final);
        $this->assertStringNotContainsString('nc-block', $final);

        $this->postJson(route('admin.documents.preview', self::KEY), ['design' => 'pas du json'])->assertStatus(422);
        $this->postJson(route('admin.documents.preview', self::KEY), ['design' => ['blocks' => []]])->assertStatus(422);
    }

    public function test_saving_and_resetting_a_template(): void
    {
        Mail::fake();
        $this->actingAs($this->admin());
        $design = $this->design();
        $design['subject'] = 'Bonjour {{ eleve }}';
        $design['blocks'][] = ['type' => 'text', 'props' => ['html' => '<p><s>barré</s></p>', 'onclick' => 'x']];

        $saved = $this->putJson(route('admin.documents.update', self::KEY), ['design' => json_encode($design)])->assertOk()->json('design');
        $this->assertSame('Bonjour {{ eleve }}', $saved['subject']);
        $this->assertArrayNotHasKey('onclick', end($saved['blocks'])['props']);
        $this->assertEquals($saved, DocumentDesign::find(self::KEY)->design);
        $this->get(route('admin.documents.index'))->assertSee('Personnalisé');

        $this->delete(route('admin.documents.destroy', self::KEY))->assertRedirect(route('admin.documents.edit', self::KEY));
        $this->assertNull(DocumentDesign::find(self::KEY));
        $this->assertDatabaseHas('activity_logs', ['action' => 'Modèle remis à l\'origine']);
    }

    public function test_a_test_email_sends_the_unsaved_template_to_the_administrator(): void
    {
        Mail::fake();
        $admin = $this->admin();
        $design = $this->design();
        $design['subject'] = 'Essai pour {{ eleve }}';

        $this->actingAs($admin)->postJson(route('admin.documents.test', self::KEY), ['design' => json_encode($design)])->assertOk();

        Mail::assertSent(DocumentPreviewMail::class, fn ($mail) => $mail->hasTo($admin->email) && $mail->envelope()->subject === '[Essai] Essai pour Léa Dubois');
        $this->assertNull(DocumentDesign::find(self::KEY), 'rien n\'est enregistre');
    }

    public function test_themes_are_saved_deleted_and_a_style_can_be_given_to_every_email(): void
    {
        $this->actingAs($this->admin());
        $design = $this->design();
        $design['style']['font'] = 'georgia';
        $design['style']['background'] = '#abcdef';

        $themes = $this->postJson(route('admin.documents.themes.store', self::KEY), ['name' => 'Rentrée', 'design' => json_encode($design)])->assertOk()->json('themes');
        $saved = collect($themes)->firstWhere('name', 'Rentrée');
        $this->assertSame(['georgia', '#abcdef', true], [$saved['style']['font'], $saved['style']['background'], $saved['saved']]);
        $this->postJson(route('admin.documents.themes.store', self::KEY), ['name' => '', 'design' => json_encode($design)])->assertStatus(422);
        $this->deleteJson(route('admin.documents.themes.destroy', [self::KEY, $saved['id']]))->assertOk();
        $this->assertSame(0, DocumentTheme::count());

        $this->postJson(route('admin.documents.apply-style', self::KEY), ['design' => json_encode($design)])->assertOk();
        $test = app(DocumentTypes::class)->find('mail.test');
        $this->assertSame('#abcdef', app(DocumentDesigns::class)->design($test)['style']['background']);
        (new TestMail())->assertSeeInHtml('background:#abcdef', false)->assertSeeInHtml('E-mail de test');
    }

    public function test_a_theme_and_a_shared_look_never_change_the_page_of_a_pdf(): void
    {
        $this->actingAs($this->admin());
        $pdf = app(DocumentTypes::class)->find('pdf.reservations_pages');
        $design = $pdf->defaultDesign();
        $design['style'] = ['orientation' => 'landscape', 'footer' => 'Feuille d\'appel', 'font' => 'times'] + $design['style'];
        app(DocumentDesigns::class)->save($pdf, $design);

        $themes = app(\App\Documents\DocumentThemes::class)->all('pdf');
        $this->assertArrayNotHasKey('orientation', $themes[0]['style']);
        $this->assertSame('dejavu', $themes[0]['style']['font'], 'le theme classique d un PDF garde la police des PDF');

        $other = app(DocumentTypes::class)->find('pdf.reservations_list')->defaultDesign();
        $other['style']['font'] = 'georgia';
        $this->postJson(route('admin.documents.apply-style', 'pdf.reservations_list'), ['design' => json_encode($other)])->assertOk();

        $style = app(DocumentDesigns::class)->design($pdf)['style'];
        $this->assertSame(['georgia', 'landscape', 'Feuille d\'appel'], [$style['font'], $style['orientation'], $style['footer']]);
    }
}
