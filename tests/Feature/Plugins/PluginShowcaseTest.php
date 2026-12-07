<?php

namespace Tests\Feature\Plugins;

use App\Plugins\PluginShowcase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\Support\BuildsPlugins;
use Tests\Support\CreatesStaff;
use Tests\TestCase;

/** Page d'une extension : presentation, carrousel et notes de version, depuis le dossier installe ou l'archive signee du catalogue. */
class PluginShowcaseTest extends TestCase
{
    use BuildsPlugins, CreatesStaff, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpPlugins();
        Cache::forget('plugin_catalog');
        Http::fake(['raw.githubusercontent.com/*' => Http::response('', 404)]);
    }

    protected function tearDown(): void
    {
        $this->tearDownPlugins();
        parent::tearDown();
    }

    private function png(int $red = 200): string
    {
        $this->skipWithoutImageLibrary();
        $image = imagecreatetruecolor(16, 9);
        imagefill($image, 0, 0, imagecolorallocate($image, $red, 80, 80));
        ob_start();
        imagepng($image);

        return (string) ob_get_clean();
    }

    /** @return array<string, string> fichiers de docs/ d'une extension */
    private function docs(string $title = 'Bonjour'): array
    {
        return [
            PluginShowcase::PRESENTATION => "Dit **{$title}** aux élèves.\n\n<script>alert(1)</script>",
            PluginShowcase::CHANGELOG => json_encode([
                ['version' => '1.0.0', 'title' => 'Première version', 'notes' => "## Nouveautés\n- Une page"],
                ['version' => '1.2.0', 'title' => 'Plus rapide', 'notes' => '- Tout va plus vite'],
                ['version' => 'pas une version', 'title' => 'Ignorée', 'notes' => ''],
            ]),
            PluginShowcase::IMAGES . '/1-accueil.png' => $this->png(),
            PluginShowcase::IMAGES . '/2-admin.png' => $this->png(30),
            PluginShowcase::IMAGES . '/3-faux.png' => '<?php echo "pas une image";',
        ];
    }

    public function test_an_installed_extension_shows_its_presentation_images_and_release_notes(): void
    {
        $dir = $this->installFixture();
        foreach ($this->docs() as $name => $content) {
            @mkdir(dirname("{$dir}/{$name}"), 0755, true);
            file_put_contents("{$dir}/{$name}", $content);
        }
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.plugins.index'))->assertOk()->assertSee(route('admin.plugins.show', 'hello'), false);
        $this->actingAs($admin)->get(route('admin.plugins.show', 'hello'))->assertOk()
            ->assertSee('Dit <strong>Bonjour</strong> aux élèves.', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false)
            ->assertSeeInOrder(['1.2.0', 'Plus rapide', '1.0.0', 'Première version'])->assertDontSee('Ignorée')
            ->assertSee(route('admin.plugins.image', ['hello', 2]), false)
            ->assertDontSee(route('admin.plugins.image', ['hello', 3]), false);

        $image = $this->actingAs($admin)->get(route('admin.plugins.image', ['hello', 2]))->assertOk()->assertHeader('Content-Type', 'image/png');
        $this->assertSame($this->png(30), $image->baseResponse->getFile()->getContent());
        $this->actingAs($admin)->get(route('admin.plugins.image', ['hello', 3]))->assertNotFound(); // le faux PNG n'est pas servi
        $this->actingAs($admin)->get(route('admin.plugins.show', 'inconnue'))->assertNotFound();
    }

    public function test_an_extension_without_docs_falls_back_to_its_description(): void
    {
        $this->installFixture();

        $this->actingAs($this->admin())->get(route('admin.plugins.show', 'hello'))->assertOk()
            ->assertSee("ne fournit pas encore de notes de version")->assertDontSee('carousel-inner', false);
    }

    public function test_a_catalog_extension_is_described_from_its_signed_archive_read_once(): void
    {
        $this->fakeCatalog($this->buildPluginArchive('1.2.0', $this->docs('Catalogue')), '1.2.0');
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.plugins.index'))->assertSee('En savoir plus');
        foreach ([1, 2] as $visit) {
            $this->actingAs($admin)->get(route('admin.plugins.show', 'hello'))->assertOk()
                ->assertSee('Non installée')->assertSee('Dit <strong>Catalogue</strong>', false)->assertSee('Installer')
                ->assertSee(route('admin.plugins.image', ['hello', 2]), false);
        }
        $this->actingAs($admin)->get(route('admin.plugins.image', ['hello', 1]))->assertOk()->assertHeader('Content-Type', 'image/png');

        $this->assertCount(1, Http::recorded(fn ($request) => str_ends_with($request->url(), 'hello-1.2.0.zip')), 'archive lue une seule fois');
        $this->assertDirectoryDoesNotExist(storage_path('app/plugins-preview/hello-1.2.0/src'), 'seul docs/ est extrait');
    }

    public function test_an_update_is_described_from_the_new_version_and_a_bad_archive_from_the_installed_one(): void
    {
        $dir = $this->installFixture();
        mkdir("{$dir}/docs");
        file_put_contents("{$dir}/" . PluginShowcase::PRESENTATION, 'Version installée');
        $admin = $this->admin();

        $this->fakeCatalog($this->buildPluginArchive('2.0.0', [PluginShowcase::PRESENTATION => 'Nouvelle version']), '2.0.0');
        $this->actingAs($admin)->get(route('admin.plugins.show', 'hello'))->assertOk()
            ->assertSee('Version 2.0.0 disponible')->assertSee('Nouvelle version')->assertSee('Mettre à jour');

        mkdir(storage_path('app/plugins-preview/hello-plus-1.0.0'), 0700, true);
        Cache::forget('plugin_catalog');
        $this->fakeCatalog($this->buildPluginArchive('2.1.0', [PluginShowcase::PRESENTATION => 'Version suivante']), '2.1.0');
        $this->actingAs($admin)->get(route('admin.plugins.show', 'hello'))->assertOk()->assertSee('Version suivante');
        $this->assertDirectoryDoesNotExist(storage_path('app/plugins-preview/hello-2.0.0'), "l'apercu precedent est remplace");
        $this->assertDirectoryExists(storage_path('app/plugins-preview/hello-plus-1.0.0'), "celui d'une autre extension reste");

        Cache::forget('plugin_catalog');
        $otherKey = base64_encode(sodium_crypto_sign_secretkey(sodium_crypto_sign_keypair()));
        $this->fakeCatalog($this->buildPluginArchive('3.0.0', [PluginShowcase::PRESENTATION => 'Contrefaçon'], $otherKey), '3.0.0');
        foreach ([1, 2] as $visit) {
            $this->actingAs($admin)->get(route('admin.plugins.show', 'hello'))->assertOk()
                ->assertSee('Présentation de la version 3.0.0 indisponible')->assertSee('Version installée')->assertDontSee('Contrefaçon');
        }
        $this->assertCount(1, Http::recorded(fn ($request) => str_ends_with($request->url(), 'hello-3.0.0.zip')), 'echec retenu quelques minutes');
    }

    public function test_only_administrators_open_the_page(): void
    {
        $this->installFixture();

        $this->actingAs($this->staff(['reservations.manage']))->get(route('admin.plugins.show', 'hello'))->assertRedirect();
        $this->actingAs($this->staff(['reservations.manage']))->get(route('admin.plugins.image', ['hello', 1]))->assertRedirect();
    }
}
