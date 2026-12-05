<?php

namespace Tests\Unit;

use App\Support\CsvReader;
use PHPUnit\Framework\TestCase;

class CsvReaderTest extends TestCase
{
    public function test_the_delimiter_of_the_first_line_is_used(): void
    {
        $this->assertSame([1 => ['a', 'b,c'], 2 => ['d', 'e']], CsvReader::rows("a;b,c\nd;e\n"));
        $this->assertSame([1 => ['a', 'b'], 2 => ['c', 'd']], CsvReader::rows("a\tb\r\nc\td\r\n"));
        $this->assertSame([1 => ['seule']], CsvReader::rows('seule'));
    }

    public function test_empty_lines_are_dropped_and_line_numbers_kept(): void
    {
        $this->assertSame([2 => ['a', 'b'], 4 => ['c', 'd']], CsvReader::rows("\na,b\n , \n c ,d\n"));
    }

    public function test_bom_and_windows_1252_become_plain_utf8(): void
    {
        $this->assertSame([1 => ['Léa', 'Zoé']], CsvReader::rows("\xEF\xBB\xBFLéa;Zoé"));
        $this->assertSame([1 => ['Léa', 'Zoé']], CsvReader::rows(mb_convert_encoding('Léa;Zoé', 'Windows-1252', 'UTF-8')));
    }

    public function test_quoted_cells_keep_their_delimiters_and_line_breaks(): void
    {
        $this->assertSame([1 => ['Titre', 'Un "grand"; livre'], 3 => ['x', "deux\nlignes"]],
            CsvReader::rows("Titre;\"Un \"\"grand\"\"; livre\"\n\nx;\"deux\nlignes\"\n"));
    }
}
