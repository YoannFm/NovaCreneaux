<?php

namespace Tests\Unit;

use App\Support\FileSize;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Finder\Finder;

class FileSizeTest extends TestCase
{
    public function test_sizes_are_written_in_french(): void
    {
        $this->assertSame('0 o', FileSize::format(0));
        $this->assertSame('10 o', FileSize::format(10));
        $this->assertSame('1023 o', FileSize::format(1023));
        $this->assertSame('1 Ko', FileSize::format(1024));
        $this->assertSame('1,5 Mo', FileSize::format(1572864));
        $this->assertSame('2 Go', FileSize::format(2 * 1024 ** 3));
        $this->assertSame('1,25 Mo', FileSize::format(1310720, 2));
        $this->assertSame('2048 To', FileSize::format(2 * 1024 ** 5));
    }

    /** Le site n'exige pas l'extension intl : les fonctions de Laravel qui la demandent donnaient une erreur 500. */
    public function test_no_page_uses_a_number_helper_that_needs_intl(): void
    {
        $root = dirname(__DIR__, 2);
        $files = Finder::create()->files()->in(["$root/app", "$root/resources/views"])->name(['*.php']);
        $offenders = [];
        foreach ($files as $file) {
            if (preg_match('/Number::(format|fileSize|currency|percentage|spell|spellOrdinal|ordinal|forHumans|abbreviate|summarize)\s*\(/', $file->getContents())) {
                $offenders[] = $file->getRelativePathname();
            }
        }

        $this->assertSame([], $offenders, 'Utiliser App\Support\FileSize ou number_format() : l\'extension intl peut manquer sur le serveur.');
    }
}
