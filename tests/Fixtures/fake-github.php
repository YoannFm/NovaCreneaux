<?php
/**
 * Faux GitHub pour le serveur integre de PHP (OneFileInstallerTest) : derniere release 1.2.0 de Owner/Repo et ses
 * fichiers, lus dans le dossier FAKE_GITHUB_DIST.
 */
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

if ($path === '/repos/Owner/Repo/releases/latest') {
    header('Content-Type: application/json');
    echo json_encode(['tag_name' => 'v1.2.0']);

    return true;
}

if (preg_match('#^/Owner/Repo/releases/download/v1\.2\.0/([\w.-]+)$#', $path, $match)
    && is_file($file = getenv('FAKE_GITHUB_DIST') . '/' . $match[1])) {
    readfile($file);

    return true;
}

http_response_code(404);

return true;
