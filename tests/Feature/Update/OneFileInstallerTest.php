<?php

namespace Tests\Feature\Update;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Symfony\Component\Process\Process;
use Tests\TestCase;
use ZipArchive;

require_once __DIR__ . '/../../../scripts/release/lib.php';

/**
 * Installateur en un fichier (scripts/release/installer) : construit par les scripts de publication, servi par le
 * serveur integre de PHP, il telecharge une fausse release depuis un faux GitHub local.
 */
class OneFileInstallerTest extends TestCase
{
    private string $workDir;
    private string $secretKey;
    /** @var list<Process> */
    private array $servers = [];
    private ?string $github = null;

    protected function setUp(): void
    {
        parent::setUp();
        Http::allowStrayRequests();
        $this->workDir = sys_get_temp_dir() . '/nc-installer-' . bin2hex(random_bytes(4));
        mkdir("{$this->workDir}/dist", 0755, true);
        $pair = sodium_crypto_sign_keypair();
        $this->secretKey = base64_encode(sodium_crypto_sign_secretkey($pair));
        $this->makeRoot(base64_encode(sodium_crypto_sign_publickey($pair)));
        $this->github = $this->serve("{$this->workDir}/dist", __DIR__ . '/../../Fixtures/fake-github.php');
    }

    protected function tearDown(): void
    {
        foreach ($this->servers as $server) {
            $server->stop(0);
        }
        File::deleteDirectory($this->workDir);
        parent::tearDown();
    }

    public function test_it_installs_the_latest_signed_release_then_removes_itself(): void
    {
        $this->publish(['app/Example.php' => 'site', 'public/index.php' => 'accueil', 'artisan' => 'cli', '.env.example' => "APP_NAME=Nova\nAPP_KEY=\nAPP_INSTALLED=false\n"]);
        $site = $this->site();

        $page = $this->request($site, 'GET');
        $this->assertStringContainsString('Installer la version 1.2.0', $page['body']);

        $response = $this->request($site, 'POST');
        $this->assertSame(303, $response['status']);
        $this->assertSame('install', $response['location']);

        $base = "{$this->workDir}/site";
        $this->assertSame('site', file_get_contents("{$base}/app/Example.php"));
        $this->assertSame('accueil', file_get_contents("{$base}/public/index.php"));
        $this->assertFileExists("{$base}/artisan");
        $this->assertFileDoesNotExist("{$base}/release.json");
        $this->assertFileDoesNotExist("{$base}/.novacreneaux-install.zip");
        $this->assertFileDoesNotExist("{$base}/public/" . RELEASE_INSTALLER_NAME);
        $this->assertDirectoryExists("{$base}/storage/framework/sessions");
        $this->assertDirectoryExists("{$base}/bootstrap/cache");
        $this->assertMatchesRegularExpression('/^APP_KEY=base64:[A-Za-z0-9+\/]{43}=$/m', file_get_contents("{$base}/.env"));
        $this->assertStringContainsString('APP_NAME=Nova', file_get_contents("{$base}/.env"));
    }

    public function test_a_wrong_signature_installs_nothing(): void
    {
        $this->publish(['app/Example.php' => 'site', 'artisan' => 'cli', '.env.example' => "APP_KEY=\n"]);
        file_put_contents("{$this->workDir}/dist/novacreneaux-1.2.0.zip.sig", base64_encode(str_repeat('x', SODIUM_CRYPTO_SIGN_BYTES)));
        $site = $this->site();

        $response = $this->request($site, 'POST');

        $this->assertSame(200, $response['status']);
        $this->assertStringContainsString('La signature de l&#039;archive ne correspond pas', $response['body']);
        $this->assertFileDoesNotExist("{$this->workDir}/site/artisan");
        $this->assertDirectoryDoesNotExist("{$this->workDir}/site/app");
        $this->assertFileDoesNotExist("{$this->workDir}/site/.novacreneaux-install.zip");
        $this->assertFileExists("{$this->workDir}/site/public/" . RELEASE_INSTALLER_NAME);
    }

    public function test_a_signed_archive_with_a_forbidden_path_installs_nothing(): void
    {
        $this->publish(['app/Example.php' => 'site', 'artisan' => 'cli', '.env' => 'APP_KEY=piege']);
        $site = $this->site();

        $response = $this->request($site, 'POST');

        $this->assertStringContainsString('Chemin refusé dans l&#039;archive : .env', $response['body']);
        $this->assertDirectoryDoesNotExist("{$this->workDir}/site/app");
        $this->assertFileDoesNotExist("{$this->workDir}/site/.env");
    }

    public function test_it_refuses_a_folder_that_is_not_public_or_already_holds_a_site(): void
    {
        $this->publish(['app/Example.php' => 'site', 'artisan' => 'cli', '.env.example' => "APP_KEY=\n"]);

        $notPublic = $this->site('www');
        $page = $this->request($notPublic, 'POST');
        $this->assertStringContainsString('La racine du site doit être un dossier nommé public', $page['body']);
        $this->assertStringNotContainsString('Installer la version', $page['body']);
        $this->assertFileDoesNotExist("{$this->workDir}/site/artisan");

        file_put_contents("{$this->workDir}/site/artisan", 'deja la');
        $installed = $this->site();
        $page = $this->request($installed, 'POST');
        $this->assertStringContainsString('NovaCreneaux est déjà dans ce dossier', $page['body']);
        $this->assertSame('deja la', file_get_contents("{$this->workDir}/site/artisan"));
    }

    public function test_the_release_workflow_builds_and_attaches_the_installer_of_this_repository(): void
    {
        $path = release_build_installer(base_path(), "{$this->workDir}/real");
        $lint = new Process([PHP_BINARY, '-l', $path]);
        $lint->run();
        $this->assertTrue($lint->isSuccessful(), $lint->getOutput());
        $this->assertStringContainsString("const INSTALLER_PUBLIC_KEY = '" . config('nova.update_public_key') . "'", file_get_contents($path));
        $this->assertStringContainsString("const INSTALLER_REPO = '" . config('nova.repo') . "'", file_get_contents($path));

        $workflow = file_get_contents(base_path('.github/workflows/release.yml'));
        $this->assertStringContainsString('php scripts/release/installer.php --output=dist', $workflow);
        $this->assertStringContainsString('dist/' . RELEASE_INSTALLER_NAME, $workflow);
    }

    /** Racine factice du depot : ce que release_build_installer lit (config, composer.json, PathPolicy). */
    private function makeRoot(string $publicKey): void
    {
        $root = "{$this->workDir}/root";
        mkdir("{$root}/config", 0755, true);
        mkdir("{$root}/app/Services/Update", 0755, true);
        copy(base_path('app/Services/Update/PathPolicy.php'), "{$root}/app/Services/Update/PathPolicy.php");
        file_put_contents("{$root}/config/nova.php", "<?php return ['version' => '1.2.0', 'repo' => 'Owner/Repo', 'update_public_key' => '{$publicKey}'];");
        file_put_contents("{$root}/composer.json", '{"require": {"php": "^8.3"}}');
    }

    /** Release 1.2.0 signee dans le faux GitHub ; l'archive contient exactement $files (plus release.json). */
    private function publish(array $files): void
    {
        $zip = new ZipArchive();
        $path = "{$this->workDir}/dist/novacreneaux-1.2.0.zip";
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        foreach ($files as $name => $content) {
            $zip->addFromString($name, $content);
        }
        $zip->addFromString('release.json', json_encode(['name' => 'novacreneaux', 'version' => '1.2.0']));
        $zip->close();
        release_sign($path, $this->secretKey);
    }

    /** Dossier du site avec l'installateur dans $public, servi par PHP ; adresse de l'installateur. */
    private function site(string $public = 'public'): string
    {
        $dir = "{$this->workDir}/site/{$public}";
        File::ensureDirectoryExists($dir);
        release_build_installer("{$this->workDir}/root", $dir);

        return $this->serve($dir) . '/' . RELEASE_INSTALLER_NAME;
    }

    private function serve(string $documentRoot, ?string $router = null): string
    {
        $socket = stream_socket_server('tcp://127.0.0.1:0');
        $port = (int) substr(strrchr(stream_socket_get_name($socket, false), ':'), 1);
        fclose($socket);

        $command = [PHP_BINARY, '-S', "127.0.0.1:{$port}", '-t', $documentRoot];
        $server = new Process($router === null ? $command : [...$command, $router], null, [
            'NOVA_INSTALLER_API' => $this->github ?? '',
            'NOVA_INSTALLER_DOWNLOADS' => $this->github ?? '',
            'FAKE_GITHUB_DIST' => "{$this->workDir}/dist",
        ]);
        $server->start();
        $this->servers[] = $server;
        for ($try = 0; $try < 50 && !@fsockopen('127.0.0.1', $port); $try++) {
            usleep(100_000);
        }

        return "http://127.0.0.1:{$port}";
    }

    /** @return array{status: int, location: ?string, body: string} */
    private function request(string $url, string $method): array
    {
        $response = Http::withOptions(['allow_redirects' => false])->timeout(60)->send($method, $url);

        return ['status' => $response->status(), 'location' => $response->header('Location') ?: null, 'body' => $response->body()];
    }
}
