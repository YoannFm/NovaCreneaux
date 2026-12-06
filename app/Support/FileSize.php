<?php

namespace App\Support;

/**
 * Taille de fichier lisible, en francais (« 1,5 Mo »). Sans l'extension PHP intl, que le site n'exige pas :
 * la fonction fileSize de Number (Laravel) en a besoin et la page Mise a jour repondait 500 sur un serveur qui ne l'a pas.
 */
final class FileSize
{
    private const UNITS = ['o', 'Ko', 'Mo', 'Go', 'To'];

    public static function format(int $bytes, int $precision = 1): string
    {
        $size = max(0, $bytes);
        $unit = 0;
        while ($size >= 1024 && $unit < count(self::UNITS) - 1) {
            $size /= 1024;
            $unit++;
        }
        $number = number_format($size, $unit === 0 ? 0 : $precision, ',', '');
        if (str_contains($number, ',')) {
            $number = rtrim(rtrim($number, '0'), ','); // 2,0 Mo -> 2 Mo
        }

        return $number . ' ' . self::UNITS[$unit];
    }
}
