<?php

namespace Tests;

use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Passer d'un utilisateur a un autre dans un meme test : une session reelle n'appartient qu'a un compte (le middleware
     * EndSessionsOnPasswordChange ferme une session dont l'empreinte du mot de passe ne correspond plus), on repart donc d'une session neuve.
     */
    public function actingAs(\Illuminate\Contracts\Auth\Authenticatable $user, $guard = null)
    {
        $current = $this->app['auth']->guard('web')->user();
        if ($current !== null && $current->getAuthIdentifier() !== $user->getAuthIdentifier()) {
            $this->flushSession();
        }

        return parent::actingAs($user, $guard);
    }

    /**
     * Ignore le test quand l'extension PHP gd est absente : les tests qui fabriquent une image de reference
     * (logo, image de document, apercu d'extension) ne peuvent pas tourner sans elle. Sur le poste et la CI, gd
     * est present et ces tests s'executent normalement.
     */
    protected function skipWithoutImageLibrary(): void
    {
        if (! \function_exists('imagecreatetruecolor')) {
            $this->markTestSkipped("Extension PHP gd absente : test d'image ignoré.");
        }
    }

    /**
     * Verrou d'installation, dossier du logo et dossier des sauvegardes de la base propres a chaque test : ceux de la
     * copie de travail ne sont jamais touches (un test qui appelle toutes les routes, MalformedInputTest, y deposait
     * une sauvegarde a chaque passage).
     *
     * @var list<string>
     */
    private array $temporaryPaths = [];

    protected function setUp(): void
    {
        parent::setUp();
        $id = bin2hex(random_bytes(6));
        config([
            'nova.install_lock' => $this->temporaryPath("nc-installed-{$id}.lock"),
            'nova.logo_directory' => $this->temporaryPath("nc-logo-{$id}"),
            'nova.backups.directory' => $this->temporaryPath("nc-backups-{$id}"),
            'nova.scheduler_heartbeat' => $this->temporaryPath("nc-scheduler-heartbeat-{$id}"),
            'nova.documents.images_directory' => $this->temporaryPath("nc-document-images-{$id}"),
        ]);
    }

    protected function tearDown(): void
    {
        $files = new Filesystem();
        foreach ($this->temporaryPaths as $path) {
            is_dir($path) ? $files->deleteDirectory($path) : @unlink($path);
        }
        parent::tearDown();
    }

    /** Fichier ou dossier temporaire du test, supprime a la fin du test. */
    private function temporaryPath(string $name): string
    {
        return $this->temporaryPaths[] = sys_get_temp_dir() . '/' . $name;
    }
}
