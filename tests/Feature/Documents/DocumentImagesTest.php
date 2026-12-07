<?php

namespace Tests\Feature\Documents;

use App\Documents\DocumentDesigns;
use App\Documents\DocumentImages;
use App\Documents\DocumentPdf;
use App\Documents\DocumentTypes;
use App\Mail\TestMail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\Support\CreatesStaff;
use Tests\TestCase;

class DocumentImagesTest extends TestCase
{
    use CreatesStaff, RefreshDatabase;

    private function upload(): string
    {
        $this->skipWithoutImageLibrary();

        return $this->actingAs($this->admin())->post(route('admin.document-images.store'), ['image' => UploadedFile::fake()->image('photo.png', 40, 30)],
            ['Accept' => 'application/json'])->assertOk()->json('name');
    }

    public function test_an_image_is_uploaded_listed_served_and_deleted_by_administrators_only(): void
    {
        $name = $this->upload();
        $this->assertMatchesRegularExpression(DocumentImages::NAME, $name);
        // Adresse sans extension (un serveur web sert lui-meme les .png) ; le nom complet des anciennes adresses reste servi
        $address = DocumentImages::address($name);
        $images = $this->getJson(route('admin.document-images.index'))->json('images');
        $this->assertSame([[$name, $address]], array_map(fn (array $image) => [$image['name'], $image['address']], $images));
        $this->assertSame(url("/images/{$address}"), app(DocumentImages::class)->url($name));
        $this->get(route('document.image', $address))->assertOk()->assertHeader('Content-Type', 'image/png')
            ->assertHeader('Cache-Control', 'immutable, max-age=31536000, public');
        $this->get(route('document.image', $name))->assertOk();
        $this->get(route('document.image', 'img_0000000000000000'))->assertNotFound();

        $this->post(route('admin.document-images.store'), ['image' => UploadedFile::fake()->create('script.php', 10, 'application/x-php')])
            ->assertStatus(422)->assertJsonPath('message', 'Le champ image doit être une image.');
        $this->actingAs($this->staff(['pages']))->post(route('admin.document-images.store'), ['image' => UploadedFile::fake()->image('x.png')])->assertRedirect();
        $this->assertCount(1, app(DocumentImages::class)->all(), 'le personnel delegue n\'envoie rien');

        $this->actingAs($this->admin())->deleteJson(route('admin.document-images.destroy', $address))->assertOk();
        $this->get(route('document.image', $address))->assertNotFound();
        $this->deleteJson(route('admin.document-images.destroy', $address))->assertNotFound();
        $this->assertDatabaseHas('activity_logs', ['action' => 'Image de modèle supprimée']);
    }

    public function test_a_page_gets_a_background_image_or_a_slideshow(): void
    {
        $first = $this->upload();
        $second = $this->upload();
        $type = app(DocumentTypes::class)->find('page.login');
        $design = $type->defaultDesign();
        $design['style']['page_bg_images'] = [$first, 'img_invalide.png', '../.env'];
        app(DocumentDesigns::class)->save($type, $design);
        auth()->logout();

        $this->get(route('login'))->assertSee('class="nc-page-background"', false)->assertSee(app(DocumentImages::class)->url($first), false)
            ->assertSee('position:fixed;inset:0;', false)->assertDontSee('nc-slide', false);

        $design['style'] = ['page_bg_images' => [$first, $second], 'page_bg_mode' => 'slideshow', 'page_bg_interval' => 5] + $design['style'];
        app(DocumentDesigns::class)->save($type, $design);
        $this->get(route('login'))->assertSee('@keyframes nc-slide', false)->assertSee('animation:nc-slide 10s linear -5s infinite;', false)
            ->assertSee('prefers-reduced-motion', false);
    }

    public function test_the_image_block_works_in_an_email_and_in_a_pdf(): void
    {
        $name = $this->upload();
        $type = app(DocumentTypes::class)->find('mail.test');
        $design = $type->defaultDesign();
        $design['blocks'][] = ['type' => 'image', 'props' => ['image' => $name, 'width' => 200, 'alt' => 'Photo du {{ site }}', 'link' => 'javascript:alert(1)']];
        app(DocumentDesigns::class)->save($type, $design);

        (new TestMail())->assertSeeInHtml('src="' . app(DocumentImages::class)->url($name) . '"', false)->assertSeeInHtml('alt="Photo du NovaCreneaux"', false)
            ->assertDontSeeInHtml('javascript:', false);

        $pdf = app(DocumentTypes::class)->find('pdf.reservations_list');
        $pdfDesign = $pdf->defaultDesign();
        array_unshift($pdfDesign['blocks'], ['type' => 'image', 'props' => ['image' => $name]]);
        $this->assertStringContainsString('/Subtype /Image', app(DocumentPdf::class)->fromDesign($pdf, \App\Documents\Design::normalize($pdfDesign, $pdf), $pdf->sample()));
    }
}
