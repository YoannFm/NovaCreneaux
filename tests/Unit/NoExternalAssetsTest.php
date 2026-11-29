<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Aucun gabarit ne charge de script, de feuille de style, de police ou d'image depuis un autre serveur (CDN, polices en
 * ligne) : l'adresse IP des visiteurs n'est transmise a aucun tiers, et les licences des fichiers livres sont declarees
 * (THIRD-PARTY-NOTICES.md). Les liens que l'on clique (href d'un <a>) ne sont pas concernes.
 */
class NoExternalAssetsTest extends TestCase
{
    public function test_views_load_no_resource_from_another_server(): void
    {
        $root = dirname(__DIR__, 2);
        $found = [];
        $views = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("{$root}/resources/views", RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($views as $file) {
            if (!str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }
            $content = file_get_contents($file->getPathname());
            $patterns = [
                '/<(?:script|img|iframe|source)\b[^>]*\bsrc=["\'](?:https?:)?\/\//i',
                '/<link\b[^>]*\bhref=["\'](?:https?:)?\/\//i',
                '/@import\s+url\(["\']?(?:https?:)?\/\//i',
                '/url\(["\']?(?:https?:)?\/\/[^)]*\.(?:woff2?|ttf|otf|css)/i',
            ];
            foreach ($patterns as $pattern) {
                if (preg_match($pattern, $content, $match)) {
                    $found[] = substr($file->getPathname(), strlen($root) + 1) . ' : ' . $match[0];
                }
            }
        }

        $this->assertSame([], $found, 'Ressource chargee depuis un autre serveur');
    }
}
