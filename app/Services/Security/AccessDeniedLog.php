<?php

namespace App\Services\Security;

use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * `Accès refusé` au journal quand un compte connecte ouvre une page d'administration qui ne lui est pas permise : un
 * compte qui explore l'administration se voit. Une meme page pour un meme compte n'est inscrite qu'une fois toutes
 * les 10 minutes (un lien garde en favori ne remplit pas le journal).
 */
final class AccessDeniedLog
{
    private const REPEAT_MINUTES = 10;

    public static function record(Request $request, string $reason): void
    {
        try {
            $key = 'access-denied|' . $request->user()?->id . '|' . sha1($request->path());
            if (Cache::add($key, true, now()->addMinutes(self::REPEAT_MINUTES))) {
                ActivityLogger::log('Accès refusé', $reason);
            }
        } catch (\Throwable) {
            // Le refus est rendu quoi qu'il arrive
        }
    }
}
