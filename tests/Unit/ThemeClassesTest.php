<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;

/**
 * Chaque classe CSS ecrite dans les gabarits a un style (theme commun, Bootstrap Icons, app.css, feuilles de l'editeur,
 * blocs <style> des gabarits) ou sert a un script. Sinon elle ne fait rien : style perdu (les sous-menus du menu lateral
 * en 1.9.2, quand le theme d'Azuriom a ete remplace par AdminKit) ou classe inerte a retirer.
 */
class ThemeClassesTest extends TestCase
{
    private const STYLESHEETS = [
        'public/assets/vendor/admin.css',
        'public/vendor/bootstrap-icons/bootstrap-icons.min.css',
        'public/build/assets/*.css',
        'public/assets/documents/*.css',
    ];

    private const SCRIPTS = ['public/assets/documents/*.js', 'resources/admin-theme/*.js', 'resources/js/*.js'];

    public function test_every_class_of_the_views_is_styled_or_used_by_a_script(): void
    {
        $root = dirname(__DIR__, 2);
        $views = $this->views($root);

        $known = $this->styledClasses($root, $views) + $this->scriptedClasses($root, $views);
        $unknown = [];
        foreach ($views as $path => $content) {
            foreach ($this->usedClasses($content) as $class) {
                if (!isset($known[$class])) {
                    $unknown[$class] = "{$class} ({$path})";
                }
            }
        }
        ksort($unknown);

        $this->assertSame([], array_values($unknown), 'Classe sans style ni script : style perdu, ou classe a retirer');
    }

    /** @return array<string, string> chemin relatif => contenu */
    private function views(string $root): array
    {
        $views = [];
        $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator("{$root}/resources/views", RecursiveDirectoryIterator::SKIP_DOTS));
        foreach ($files as $file) {
            if (str_ends_with($file->getFilename(), '.blade.php')) {
                $views[substr($file->getPathname(), strlen($root) + 1)] = file_get_contents($file->getPathname());
            }
        }

        return $views;
    }

    /** Classes des attributs class="..." hors des scripts, sans les parties calculees (Blade, prefixes comme bg-{{ $couleur }}). */
    private function usedClasses(string $view): array
    {
        $html = preg_replace('/<script\b.*?<\/script>/s', '', $view);
        preg_match_all('/\bclass="([^"]*)"/', $html, $attributes);
        $classes = [];
        foreach ($attributes[1] as $list) {
            $list = preg_replace('/\{\{.*?\}\}|\{!!.*?!!\}|@\w+(\((?:[^()]|\((?:[^()]|\([^()]*\))*\))*\))?/s', ' ', $list);
            foreach (preg_split('/\s+/', trim($list)) as $class) {
                // Un nom qui finit par « - » est le debut d'une classe calculee : bg-{{ $couleur }}
                if (preg_match('/^[a-zA-Z][\w-]*[a-zA-Z0-9_]$/', $class)) {
                    $classes[] = $class;
                }
            }
        }

        return array_unique($classes);
    }

    /** @return array<string, true> */
    private function styledClasses(string $root, array $views): array
    {
        $css = '';
        foreach (self::STYLESHEETS as $pattern) {
            foreach (glob("{$root}/{$pattern}") as $file) {
                $css .= file_get_contents($file);
            }
        }
        foreach ($views as $content) {
            preg_match_all('/<style\b[^>]*>(.*?)<\/style>/s', $content, $blocks);
            $css .= implode("\n", $blocks[1]);
        }
        preg_match_all('/\.(-?[_a-zA-Z][\w-]*)/', $css, $selectors);

        return array_fill_keys($selectors[1], true);
    }

    /** Classes citees par un script (selecteur « .nom », classList, getElementsByClassName), y compris les attributs onclick. */
    private function scriptedClasses(string $root, array $views): array
    {
        $js = '';
        foreach (self::SCRIPTS as $pattern) {
            foreach (glob("{$root}/{$pattern}") as $file) {
                $js .= file_get_contents($file);
            }
        }
        foreach ($views as $content) {
            preg_match_all('/<script\b[^>]*>(.*?)<\/script>|\bon\w+="([^"]*)"/s', $content, $blocks);
            $js .= implode("\n", $blocks[1]) . implode("\n", $blocks[2]);
        }
        preg_match_all('/\.([_a-zA-Z][\w-]*)|classList\.\w+\(\s*[\'"]([\w-]+)|getElementsByClassName\(\s*[\'"]([\w-]+)/', $js, $matches);

        return array_fill_keys(array_filter(array_merge($matches[1], $matches[2], $matches[3])), true);
    }
}
