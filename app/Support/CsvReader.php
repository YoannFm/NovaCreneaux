<?php

namespace App\Support;

/**
 * Lecture d'un CSV produit par un tableur ou un logiciel exporte : separateur virgule, point-virgule
 * (Excel en francais) ou tabulation, detecte sur la premiere ligne ; encodage UTF-8 (avec ou sans marque BOM)
 * ou Windows-1252 (Excel "CSV separateur virgule"), converti en UTF-8. Utilisee par l'import des comptes
 * et par les extensions (un fichier importe se lit partout de la meme facon).
 */
final class CsvReader
{
    private const DELIMITERS = [';', ',', "\t"];
    private const UTF8_BOM = "\xEF\xBB\xBF";

    /**
     * Lignes non vides, numerotees comme dans le fichier (la premiere vaut 1), cellules sans espaces autour.
     * L'en-tete eventuel est la premiere ligne rendue : a l'appelant de le reconnaitre.
     * @return array<int, list<string>>
     */
    public static function rows(string $content): array
    {
        $content = self::toUtf8($content);
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $content);
        rewind($stream);

        $rows = [];
        $line = 0;
        $delimiter = self::delimiter($content);
        while (($row = fgetcsv($stream, null, $delimiter, '"', '')) !== false) {
            $line++;
            $cells = array_map(fn (?string $cell) => trim((string) $cell), $row);
            if (implode('', $cells) !== '') {
                $rows[$line] = $cells;
            }
        }
        fclose($stream);

        return $rows;
    }

    private static function toUtf8(string $content): string
    {
        if (str_starts_with($content, self::UTF8_BOM)) {
            $content = substr($content, strlen(self::UTF8_BOM));
        }

        // Excel "CSV (separateur : virgule)" enregistre en Windows-1252 : "Léa" n'y est pas de l'UTF-8 valide
        return mb_check_encoding($content, 'UTF-8') ? $content : mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
    }

    /** Le separateur le plus frequent de la premiere ligne non vide (virgule par defaut). */
    private static function delimiter(string $content): string
    {
        $first = strtok(ltrim($content), "\r\n") ?: '';
        $counts = array_map(fn (string $delimiter) => substr_count($first, $delimiter), self::DELIMITERS);

        return max($counts) > 0 ? self::DELIMITERS[array_search(max($counts), $counts, true)] : ',';
    }
}
