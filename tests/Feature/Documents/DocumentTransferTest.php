<?php

namespace Tests\Feature\Documents;

use App\Documents\DocumentImages;
use App\Documents\DocumentTransfer;
use App\Documents\DocumentTypes;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\Support\CreatesStaff;
use Tests\TestCase;

/** Export et import d'un modele, un a la fois, depuis l'editeur (fichier JSON avec ses images). */
class DocumentTransferTest extends TestCase
{
    use CreatesStaff, RefreshDatabase;

    private function design(string $key): array
    {
        return app(DocumentTypes::class)->find($key)->defaultDesign();
    }

    private function export(string $key, array $design): array
    {
        $response = $this->actingAs($this->admin())->post(route('admin.documents.export', $key), ['design' => json_encode($design)])->assertOk()
            ->assertHeader('Content-Disposition', 'attachment; filename="modele-' . str_replace('.', '-', $key) . '.json"');

        return json_decode($response->getContent(), true);
    }

    private function import(string $key, array|string $file)
    {
        $json = is_array($file) ? json_encode($file) : $file;

        return $this->actingAs($this->admin())->post(route('admin.documents.import', $key),
            ['file' => UploadedFile::fake()->createWithContent('modele.json', $json)], ['Accept' => 'application/json']);
    }

    public function test_a_model_travels_to_another_site_with_its_images_without_being_saved(): void
    {
        $this->skipWithoutImageLibrary();
        $image = $this->actingAs($this->admin())->post(route('admin.document-images.store'), ['image' => UploadedFile::fake()->image('logo.png', 30, 20)],
            ['Accept' => 'application/json'])->json('name');
        $design = $this->design('mail.reservation_confirmed');
        $design['subject'] = 'Votre place est réservée';
        $design['blocks'][] = ['type' => 'image', 'props' => ['image' => $image]];

        $file = $this->export('mail.reservation_confirmed', $design);
        $this->assertSame(DocumentTransfer::FORMAT, $file['format']);
        $this->assertSame([$image], array_keys($file['images']));
        $this->assertDatabaseHas('activity_logs', ['action' => 'Modèle exporté']);

        // Autre site : bibliotheque d'images vide
        File::cleanDirectory(app(DocumentImages::class)->directory());
        $result = $this->import('mail.reservation_confirmed', $file)->assertOk()->assertJsonPath('message', 'Modèle importé : vérifiez-le, puis enregistrez.');
        $this->assertSame('Votre place est réservée', $result->json('design.subject'));
        $imported = collect($result->json('design.blocks'))->firstWhere('type', 'image')['props']['image'];
        $this->assertNotSame($image, $imported, 'nom neuf dans ce site');
        $this->assertSame($file['images'][$image], base64_encode((string) file_get_contents(app(DocumentImages::class)->path($imported))));
        $this->assertDatabaseMissing('document_designs', ['type' => 'mail.reservation_confirmed']);

        // Meme image deja presente : reprise, pas de doublon
        $this->import('mail.reservation_confirmed', $file)->assertOk();
        $this->assertCount(1, app(DocumentImages::class)->all());
    }

    public function test_a_model_of_another_document_of_the_same_kind_is_adapted(): void
    {
        $file = $this->export('mail.reservation_cancelled', $this->design('mail.reservation_cancelled'));

        $this->import('mail.reservation_confirmed', $file)->assertOk()
            ->assertJsonPath('message', 'Modèle de « Réservation annulée » importé : les informations propres à ce document ont été retirées s\'il y en avait. Vérifiez-le, puis enregistrez.');
    }

    public function test_wrong_files_are_refused_with_a_reason(): void
    {
        $pdf = $this->export('pdf.reservations_list', $this->design('pdf.reservations_list'));

        $this->import('mail.reservation_confirmed', $pdf)->assertStatus(422)
            ->assertJsonPath('message', 'Ce fichier est le modèle d\'un PDF : il ne s\'importe que dans un e-mail.');
        $this->import('mail.reservation_confirmed', 'pas du JSON')->assertStatus(422)
            ->assertJsonPath('message', 'Ce fichier n\'est pas un modèle exporté par NovaCreneaux.');
        $this->import('mail.reservation_confirmed', ['version' => 2] + $pdf)->assertStatus(422);

        // Une « image » qui n'en est pas une n'entre pas dans la bibliotheque
        $mail = $this->export('mail.reservation_confirmed', $this->design('mail.reservation_confirmed'));
        $mail['images'] = ['img_0123456789abcdef.png' => base64_encode('<?php echo 1;')];
        $this->import('mail.reservation_confirmed', $mail)->assertStatus(422)
            ->assertJsonPath('message', 'Une image du modèle n\'est pas une image acceptée (JPG, PNG, GIF ou WebP).');
        $this->assertSame([], app(DocumentImages::class)->all());
    }

    public function test_only_administrators_export_or_import(): void
    {
        $staff = $this->staff(['pages']);
        $this->actingAs($staff)->post(route('admin.documents.export', 'page.login'), ['design' => '{}'])->assertRedirect();
        $this->actingAs($staff)->post(route('admin.documents.import', 'page.login'), ['file' => UploadedFile::fake()->createWithContent('m.json', '{}')])->assertRedirect();
    }
}
