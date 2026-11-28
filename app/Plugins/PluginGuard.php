<?php

namespace App\Plugins;

/**
 * Execute le code d'une extension appele par le site (ecouteur, bloc du tableau de bord, tache planifiee) :
 * une erreur est inscrite dans les logs avec le nom de l'extension, et l'operation du site continue.
 */
final class PluginGuard
{
    /**
     * @template T
     * @param  callable(): T  $code
     * @param  T  $fallback  valeur rendue si le code echoue
     * @return T
     */
    public static function run(string $pluginId, string $what, callable $code, mixed $fallback = null): mixed
    {
        try {
            return $code();
        } catch (\Throwable $e) {
            report(new PluginException("Extension « {$pluginId} » ({$what}) : {$e->getMessage()}", 0, $e));

            return $fallback;
        }
    }
}
