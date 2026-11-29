<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveCallbackFilterIterator;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/** Coherence typographique : certains caracteres de ponctuation sont a uniformiser dans le code du projet. */
class TypographyTest extends TestCase
{
    /** Dossiers ecrits pour le projet (les bibliotheques de public/vendor et vendor ne sont pas concernees). */
    private const DIRECTORIES = ['app', 'config', 'database', 'docs', 'lang', 'public/assets', 'resources', 'routes', 'scripts', 'tests'];

    private const CHARACTERS = ["\u{2014}", "\u{2013}"];

    /** Dossiers de travail locaux, ignores par Git (environnement Python de la documentation, dependances). */
    private const SKIPPED_DIRECTORIES = ['node_modules', '__pycache__'];

    /**
     * Ignores aussi : code et textes d'autres auteurs copies tels quels (theme compile et licences, sources d'AdminKit),
     * et fichiers produits par le test visuel (rapport, captures), hors de Git.
     */
    private const SKIPPED_PATHS = [
        'public/assets/vendor', 'resources/admin-theme/adminkit',
        'tests/Visual/report', 'tests/Visual/results', 'tests/Visual/snapshots',
    ];

    public function test_project_files_use_uniform_punctuation(): void
    {
        $root = dirname(__DIR__, 2);
        $found = [];
        foreach (self::DIRECTORIES as $directory) {
            if (!is_dir("{$root}/{$directory}")) {
                continue;
            }
            $files = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
                new RecursiveDirectoryIterator("{$root}/{$directory}", RecursiveDirectoryIterator::SKIP_DOTS),
                // Pas de dossier cache (.venv...) ni de dossier de dependances
                fn (\SplFileInfo $file) => !$file->isDir()
                    || (!str_starts_with($file->getFilename(), '.') && !in_array($file->getFilename(), self::SKIPPED_DIRECTORIES, true)
                        && !in_array(substr($file->getPathname(), strlen($root) + 1), self::SKIPPED_PATHS, true)),
            ));
            foreach ($files as $file) {
                if (!preg_match('/\.(php|js|css|json|md|yml|yaml|html|py|sh|txt)$/', $file->getFilename())) {
                    continue;
                }
                $content = file_get_contents($file->getPathname());
                foreach (self::CHARACTERS as $character) {
                    if (str_contains($content, $character)) {
                        $found[] = substr($file->getPathname(), strlen($root) + 1);
                        break;
                    }
                }
            }
        }

        $this->assertSame([], $found, 'Ponctuation a uniformiser');
    }
}
