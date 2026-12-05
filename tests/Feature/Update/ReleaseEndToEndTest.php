<?php

namespace Tests\Feature\Update;

use App\Services\Update\MlDsaSignature;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\Process\Process;
use Tests\Support\BuildsReleases;
use Tests\TestCase;

require_once __DIR__ . '/../../../scripts/release/lib.php';

/** Chaine complete : les scripts de publication fabriquent l'archive, le gestionnaire du site l'installe. */
class ReleaseEndToEndTest extends TestCase
{
    use BuildsReleases, RefreshDatabase;

    private string $sourceDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->setUpRelease();

        // Depot source de la version 1.1.0 : ce que le workflow GitHub construirait
        $this->sourceDir = $this->workDir . '/source';
        foreach (['app', 'config', 'tests', 'storage/logs'] as $dir) {
            mkdir("{$this->sourceDir}/{$dir}", 0755, true);
        }
        file_put_contents("{$this->sourceDir}/app/Old.php", 'version 1.1.0');
        file_put_contents("{$this->sourceDir}/app/New.php", 'nouveau fichier');
        file_put_contents("{$this->sourceDir}/config/nova.php", "<?php return ['version' => '1.1.0'];");
        file_put_contents("{$this->sourceDir}/composer.json", '{"require": {"php": "^8.3"}}');
        file_put_contents("{$this->sourceDir}/.env", 'APP_KEY=ne-jamais-livrer');
        file_put_contents("{$this->sourceDir}/tests/Secret.php", 'hors archive');
        file_put_contents("{$this->sourceDir}/storage/logs/laravel.log", 'hors archive');
    }

    protected function tearDown(): void
    {
        $this->tearDownRelease();
        parent::tearDown();
    }

    public function test_a_release_built_and_signed_by_the_scripts_installs_and_rolls_back(): void
    {
        $built = release_build($this->sourceDir, "{$this->workDir}/dist", '1.1.0', ['app/Removed.php']);
        $signature = release_sign($built['path'], $this->secretKey);
        $this->assertTrue(release_verify($built['path'], $this->publicKey));
        $this->fakeGithub($built['path'], $signature);

        $manager = $this->manager();
        $manager->download();
        $manager->install();
        $manager->finalize();

        $this->assertSame('version 1.1.0', file_get_contents("{$this->siteDir}/app/Old.php"));
        $this->assertSame('nouveau fichier', file_get_contents("{$this->siteDir}/app/New.php"));
        $this->assertFileDoesNotExist("{$this->siteDir}/app/Removed.php");
        $this->assertSame('APP_KEY=secret', file_get_contents("{$this->siteDir}/.env"));
        $this->assertFileDoesNotExist("{$this->siteDir}/tests/Secret.php");
        $this->assertSame('donnees', file_get_contents("{$this->siteDir}/storage/app/data.txt"));

        $manager->restore();

        $this->assertSame('ancien', file_get_contents("{$this->siteDir}/app/Old.php"));
        $this->assertFileDoesNotExist("{$this->siteDir}/app/New.php");
        $this->assertSame('sera supprime', file_get_contents("{$this->siteDir}/app/Removed.php"));
    }

    public function test_building_refuses_a_version_that_differs_from_the_code(): void
    {
        $this->expectException(\RuntimeException::class);

        release_build($this->sourceDir, "{$this->workDir}/dist", '2.0.0');
    }

    public function test_the_release_scripts_run_in_a_plain_php_process_with_the_real_config_file(): void
    {
        // Reproduit le workflow : build, sign et verify en PHP seul (sans Laravel), avec les vrais scripts,
        // le vrai PathPolicy et le vrai config/nova.php (qui utilise env() et storage_path()), cles ML-DSA comprises.
        // Les dependances (bibliotheque ML-DSA) viennent du vendor du site, comme apres composer install dans le workflow.
        $real = require base_path('config/nova.php');
        $postQuantum = MlDsaSignature::keypair();
        $project = "{$this->workDir}/project";
        foreach (['scripts/release', 'app/Services/Update', 'config'] as $dir) {
            mkdir("{$project}/{$dir}", 0755, true);
        }
        foreach (glob(base_path('scripts/release/*.php')) as $script) {
            copy($script, "{$project}/scripts/release/" . basename($script));
        }
        copy(base_path('app/Services/Update/PathPolicy.php'), "{$project}/app/Services/Update/PathPolicy.php");
        mkdir("{$project}/vendor");
        file_put_contents("{$project}/vendor/autoload.php", '<?php return require ' . var_export(base_path('vendor/autoload.php'), true) . ';');
        file_put_contents("{$project}/composer.json", '{"require": {"php": "^8.3"}}');
        file_put_contents("{$project}/config/nova.php", strtr(file_get_contents(base_path('config/nova.php')), [
            "'update_public_key' => '{$real['update_public_key']}'" => "'update_public_key' => '{$this->publicKey}'",
            "'update_public_key_mldsa' => '{$real['update_public_key_mldsa']}'" => "'update_public_key_mldsa' => '{$postQuantum['public']}'",
        ]));
        $zip = "dist/novacreneaux-{$real['version']}.zip";

        $build = $this->runInProject($project, ['scripts/release/build.php', "--version={$real['version']}", '--output=dist']);
        $unsigned = $this->runInProject($project, ['scripts/release/verify.php', $zip]);
        $withoutPostQuantum = $this->runInProject($project, ['scripts/release/sign.php', $zip], ['UPDATE_SIGNING_KEY' => $this->secretKey]);
        $sign = $this->runInProject($project, ['scripts/release/sign.php', $zip], ['UPDATE_SIGNING_KEY' => $this->secretKey, 'UPDATE_SIGNING_KEY_MLDSA' => $postQuantum['secret']]);
        $verify = $this->runInProject($project, ['scripts/release/verify.php', $zip]);

        $this->assertSame(0, $build->getExitCode(), $build->getErrorOutput() . $build->getOutput());
        $this->assertNotSame(0, $unsigned->getExitCode(), 'Une archive non signee ne doit pas etre validee.');
        $this->assertNotSame(0, $withoutPostQuantum->getExitCode(), 'Cle ML-DSA dans la config : son secret est obligatoire.');
        $this->assertStringContainsString('UPDATE_SIGNING_KEY_MLDSA', $withoutPostQuantum->getErrorOutput());
        $this->assertSame(0, $sign->getExitCode(), $sign->getErrorOutput() . $sign->getOutput());
        $this->assertSame(0, $verify->getExitCode(), $verify->getErrorOutput() . $verify->getOutput());
        $this->assertStringContainsString('Signatures ed25519 et ML-DSA valides', $verify->getOutput());
        $this->assertTrue(MlDsaSignature::verify("{$project}/{$zip}", file_get_contents("{$project}/{$zip}.mldsa.sig"), $postQuantum['public']));
    }

    public function test_the_extension_catalog_scripts_run_without_the_dependencies_of_the_site(): void
    {
        // Le workflow du catalogue des extensions lance scripts/plugins/*.php du site sans composer install
        $project = "{$this->workDir}/without-vendor";
        foreach (['scripts/release/lib.php', 'scripts/plugins/lib.php', 'app/Services/Update/PathPolicy.php', 'app/Plugins/Manifest.php'] as $file) {
            @mkdir(dirname("{$project}/{$file}"), 0755, true);
            copy(base_path($file), "{$project}/{$file}");
        }

        $process = $this->runInProject($project, ['-r', 'require "scripts/plugins/lib.php"; echo function_exists("release_sign") ? "ok" : "absent";']);

        $this->assertSame('ok', $process->getOutput(), $process->getErrorOutput());
    }

    private function runInProject(string $project, array $arguments, array $environment = []): Process
    {
        $process = new Process([PHP_BINARY, ...$arguments], $project, $environment);
        $process->run();

        return $process;
    }
}
