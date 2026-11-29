<?php

/**
 * Routeur du serveur de test visuel (php -S ... -t public tests/Visual/server.php) : l'heure du site est figee
 * (VISUAL_NOW), les captures ne changent donc pas d'un jour a l'autre. Rien n'est modifie dans le code du site.
 */

$public = dirname(__DIR__, 2) . '/public';
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if ($path !== '/' && is_file($public . $path)) {
    return false; // fichier statique (CSS, JS, images) servi tel quel
}

require dirname(__DIR__, 2) . '/vendor/autoload.php';
\Illuminate\Support\Carbon::setTestNow(getenv('VISUAL_NOW') ?: '2026-11-25 10:00:00');

$_SERVER['SCRIPT_FILENAME'] = $public . '/index.php';
require $public . '/index.php';
