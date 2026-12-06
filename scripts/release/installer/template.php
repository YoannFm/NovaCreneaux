<?php
/*
 * Installateur de NovaCreneaux en un seul fichier.
 *
 * A deposer dans le dossier public/ (la racine du site) d'un dossier vide, puis a ouvrir dans le navigateur.
 * Il controle le serveur, telecharge la derniere version publiee, verifie sa signature ed25519 avec la cle
 * publique ecrite ci-dessous, decompresse l'archive dans le dossier parent, cree .env et sa cle, se supprime,
 * puis ouvre l'assistant d'installation du site.
 *
 * Fichier genere par scripts/release/installer.php a chaque version : ne pas le modifier a la main.
 * Ecrit pour s'afficher meme sur un PHP trop ancien (pas de syntaxe propre a PHP 8) : il le dit au lieu de planter.
 */

/*__PATH_POLICY__*/

namespace {

use App\Services\Update\PathPolicy;

const INSTALLER_REPO = '__REPO__';
const INSTALLER_PUBLIC_KEY = '__PUBLIC_KEY__';
const INSTALLER_MIN_PHP = '__MIN_PHP__';
const INSTALLER_EXTENSIONS = ['sodium' => 'signature de l\'archive', 'zip' => 'décompression', 'json' => 'lecture des versions'];
const INSTALLER_MAX_BYTES = 209715200; // 200 Mo
const INSTALLER_MAX_FILES = 30000;
/** La signature porte sur l'archive entiere, lue d'un bloc : memoire relevee a ce niveau (jamais a la baisse). */
const INSTALLER_MEMORY = 536870912; // 512 Mo
/** Dossiers que l'archive ne contient pas (storage n'est jamais livre) et que le site doit trouver. */
const INSTALLER_DIRECTORIES = [
    'storage/app/public', 'storage/app/private', 'storage/framework/cache/data', 'storage/framework/sessions',
    'storage/framework/testing', 'storage/framework/views', 'storage/logs', 'bootstrap/cache',
];
/** Fichier ecrit en dernier : sa presence dit que le site est la (une decompression interrompue peut etre relancee). */
const INSTALLER_LAST_FILE = 'artisan';

/** Adresses de GitHub ; les variables d'environnement ne servent qu'aux tests (faux serveur local). */
function installer_api(): string
{
    return rtrim(getenv('NOVA_INSTALLER_API') ?: 'https://api.github.com', '/');
}

function installer_downloads(): string
{
    return rtrim(getenv('NOVA_INSTALLER_DOWNLOADS') ?: 'https://github.com', '/');
}

/** Dossier du site : le parent du dossier public/ ou se trouve ce fichier. */
function installer_base(): string
{
    return dirname(__DIR__);
}

/**
 * Controles du serveur, chacun avec ce qu'il faut faire s'il echoue.
 *
 * @return list<array{name: string, passed: bool, detail: string, hint: string}>
 */
function installer_checks(): array
{
    $base = installer_base();
    $checks = [[
        'name' => 'PHP ' . INSTALLER_MIN_PHP . ' ou plus récent',
        'passed' => version_compare(PHP_VERSION, INSTALLER_MIN_PHP, '>='),
        'detail' => PHP_VERSION,
        'hint' => 'Choisissez une version plus récente de PHP dans le panneau de votre hébergement.',
    ]];
    foreach (INSTALLER_EXTENSIONS as $extension => $usage) {
        $checks[] = [
            'name' => "Extension {$extension}",
            'passed' => extension_loaded($extension),
            'detail' => $usage,
            'hint' => 'Activez-la dans le panneau de votre hébergement (ou sudo apt install php' . PHP_MAJOR_VERSION . '.' . PHP_MINOR_VERSION . "-{$extension}).",
        ];
    }
    $checks[] = [
        'name' => 'Téléchargement possible',
        'passed' => extension_loaded('curl') || filter_var(ini_get('allow_url_fopen'), FILTER_VALIDATE_BOOLEAN),
        'detail' => 'extension curl ou allow_url_fopen',
        'hint' => 'Activez l\'extension curl de PHP, ou le réglage allow_url_fopen.',
    ];
    $checks[] = [
        'name' => 'Ce fichier est dans un dossier public/',
        'passed' => basename(__DIR__) === 'public',
        'detail' => __DIR__,
        'hint' => 'La racine du site doit être un dossier nommé public, dans un dossier vide réservé au site. Les autres fichiers du site s\'installent à côté de lui, hors de portée du Web.',
    ];
    $checks[] = [
        'name' => 'Aucun site déjà installé ici',
        'passed' => !file_exists($base . '/' . INSTALLER_LAST_FILE),
        'detail' => $base,
        'hint' => 'NovaCreneaux est déjà dans ce dossier : mettez-le à jour depuis Admin > Mise à jour, et supprimez ce fichier.',
    ];
    $checks[] = [
        'name' => 'Pas de page par défaut de l\'hébergeur',
        'passed' => !file_exists(__DIR__ . '/index.html'),
        'detail' => 'public/index.html',
        'hint' => 'Supprimez ce fichier : il s\'afficherait à la place du site.',
    ];
    $checks[] = [
        'name' => 'Dossier du site accessible en écriture',
        'passed' => is_writable($base) && is_writable(__DIR__),
        'detail' => $base,
        'hint' => "Donnez au serveur web le droit d'y écrire : sudo chown -R www-data:www-data {$base}",
    ];

    return $checks;
}

function installer_ready(array $checks): bool
{
    foreach ($checks as $check) {
        if (!$check['passed']) {
            return false;
        }
    }

    return true;
}

/**
 * Requete HTTPS, reponse en texte ou ecrite dans $saveTo. Redirections suivies (les fichiers des versions sont
 * servis par un autre domaine) : l'archive est de toute facon verifiee par sa signature.
 */
function installer_http(string $url, ?string $saveTo = null): string
{
    $headers = ['User-Agent: NovaCreneaux-installer', 'Accept: application/vnd.github+json, application/octet-stream'];
    if (extension_loaded('curl')) {
        $handle = curl_init($url);
        $file = $saveTo === null ? null : fopen($saveTo, 'wb');
        curl_setopt_array($handle, [
            CURLOPT_FOLLOWLOCATION => true, CURLOPT_MAXREDIRS => 5, CURLOPT_HTTPHEADER => $headers,
            CURLOPT_CONNECTTIMEOUT => 10, CURLOPT_TIMEOUT => 300, CURLOPT_FAILONERROR => true,
            CURLOPT_MAXFILESIZE => INSTALLER_MAX_BYTES,
        ]);
        $file === null ? curl_setopt($handle, CURLOPT_RETURNTRANSFER, true) : curl_setopt($handle, CURLOPT_FILE, $file);
        $body = curl_exec($handle);
        $error = curl_error($handle);
        if ($file !== null) {
            fclose($file);
        }
        if ($body === false) {
            throw new RuntimeException("Téléchargement impossible ({$url}) : {$error}");
        }

        return $file === null ? (string) $body : '';
    }

    $context = stream_context_create(['http' => [
        'header' => implode("\r\n", $headers), 'follow_location' => 1, 'max_redirects' => 5, 'timeout' => 300,
    ]]);
    $source = @fopen($url, 'rb', false, $context);
    if ($source === false) {
        throw new RuntimeException("Téléchargement impossible ({$url}).");
    }
    $body = $saveTo === null ? stream_get_contents($source, INSTALLER_MAX_BYTES) : '';
    if ($saveTo !== null) {
        $target = fopen($saveTo, 'wb');
        $copied = stream_copy_to_stream($source, $target, INSTALLER_MAX_BYTES + 1);
        fclose($target);
        if ($copied === false || $copied > INSTALLER_MAX_BYTES) {
            throw new RuntimeException("Téléchargement interrompu ou trop gros ({$url}).");
        }
    }
    fclose($source);

    return (string) $body;
}

/** Derniere version publiee : ['version' => 'X.Y.Z', 'tag' => 'vX.Y.Z']. */
function installer_latest(): array
{
    $data = json_decode(installer_http(installer_api() . '/repos/' . INSTALLER_REPO . '/releases/latest'), true);
    $tag = is_array($data) ? (string) ($data['tag_name'] ?? '') : '';
    if (!preg_match('/^v?(\d+\.\d+\.\d+)$/', $tag, $match)) {
        throw new RuntimeException('Aucune version publiée n\'a été trouvée.');
    }

    return ['version' => $match[1], 'tag' => $tag];
}

/** Telecharge l'archive de la version et sa signature dans le dossier du site, verifie la signature. */
function installer_download(array $release): string
{
    $name = "novacreneaux-{$release['version']}.zip";
    $prefix = installer_downloads() . '/' . INSTALLER_REPO . "/releases/download/{$release['tag']}/";
    $zip = installer_base() . '/.novacreneaux-install.zip';
    try {
        installer_http($prefix . $name, $zip);
        $signature = base64_decode(trim(installer_http($prefix . $name . '.sig')), true);
        $valid = $signature !== false && strlen($signature) === SODIUM_CRYPTO_SIGN_BYTES
            && sodium_crypto_sign_verify_detached($signature, (string) file_get_contents($zip), base64_decode(INSTALLER_PUBLIC_KEY));
        if (!$valid) {
            throw new RuntimeException('La signature de l\'archive ne correspond pas : rien n\'a été installé. Réessayez plus tard.');
        }
    } catch (Throwable $exception) {
        @unlink($zip);
        throw $exception;
    }

    return $zip;
}

/**
 * Decompresse l'archive dans le dossier du site. Tous les chemins sont controles avant la premiere ecriture, avec
 * la regle des mises a jour du site (PathPolicy) ; un lien symbolique est refuse. Le dernier fichier ecrit est
 * INSTALLER_LAST_FILE.
 */
function installer_extract(string $zipPath, string $version): void
{
    $zip = new ZipArchive();
    if ($zip->open($zipPath) !== true || $zip->numFiles > INSTALLER_MAX_FILES) {
        throw new RuntimeException('L\'archive est illisible.');
    }
    $release = json_decode((string) $zip->getFromName('release.json'), true);
    if (!is_array($release) || ($release['version'] ?? null) !== $version) {
        throw new RuntimeException('L\'archive ne correspond pas à la version annoncée.');
    }

    $files = [];
    for ($index = 0; $index < $zip->numFiles; $index++) {
        $name = (string) $zip->getNameIndex($index);
        if ($name === 'release.json' || substr($name, -1) === '/') {
            continue;
        }
        $zip->getExternalAttributesIndex($index, $system, $attributes);
        $isLink = $system === ZipArchive::OPSYS_UNIX && (($attributes >> 16) & 0170000) === 0120000;
        if ($isLink || !PathPolicy::allows($name)) {
            throw new RuntimeException("Chemin refusé dans l'archive : {$name}");
        }
        $files[$name] = $index;
    }
    if (!isset($files[INSTALLER_LAST_FILE])) {
        throw new RuntimeException('L\'archive est incomplète.');
    }
    $last = [INSTALLER_LAST_FILE => $files[INSTALLER_LAST_FILE]];
    unset($files[INSTALLER_LAST_FILE]);

    $base = installer_base();
    foreach ($files + $last as $name => $index) {
        $target = "{$base}/{$name}";
        if (!is_dir(dirname($target)) && !mkdir(dirname($target), 0755, true)) {
            throw new RuntimeException('Impossible de créer le dossier ' . dirname($name));
        }
        $source = $zip->getStream($name);
        $output = $source === false ? false : fopen($target, 'wb');
        if ($output === false || stream_copy_to_stream($source, $output) === false) {
            throw new RuntimeException("Impossible d'écrire {$name}");
        }
        fclose($output);
        fclose($source);
    }
    $zip->close();
}

/** Dossiers de travail et fichier .env avec une cle neuve (jamais remplace s'il existe deja). */
function installer_prepare(): void
{
    $base = installer_base();
    foreach (INSTALLER_DIRECTORIES as $directory) {
        if (!is_dir("{$base}/{$directory}")) {
            mkdir("{$base}/{$directory}", 0755, true);
        }
    }
    if (file_exists("{$base}/.env")) {
        return;
    }
    $key = 'base64:' . base64_encode(random_bytes(32));
    $env = preg_replace('/^APP_KEY=.*$/m', 'APP_KEY=' . $key, (string) file_get_contents("{$base}/.env.example"), 1);
    if (file_put_contents("{$base}/.env", $env) === false) {
        throw new RuntimeException('Impossible d\'écrire le fichier .env.');
    }
    chmod("{$base}/.env", 0600);
}

/** Telechargement, verification, decompression, preparation ; ce fichier se supprime a la fin. */
function installer_run(): void
{
    @set_time_limit(600);
    installer_raise_memory();
    $release = installer_latest();
    $zip = installer_download($release);
    try {
        installer_extract($zip, $release['version']);
    } finally {
        @unlink($zip);
    }
    installer_prepare();
    @unlink(__FILE__);
}

function installer_raise_memory(): void
{
    $limit = trim((string) ini_get('memory_limit'));
    $units = ['k' => 1024, 'm' => 1048576, 'g' => 1073741824];
    $bytes = (int) $limit * ($units[strtolower(substr($limit, -1))] ?? 1);
    if ($limit !== '-1' && $bytes < INSTALLER_MEMORY) {
        @ini_set('memory_limit', (string) INSTALLER_MEMORY);
    }
}

function installer_e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$error = null;
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && installer_ready(installer_checks())) {
    try {
        installer_run();
        header('Location: install', true, 303);
        exit;
    } catch (Throwable $exception) {
        $error = $exception->getMessage();
    }
}

$checks = installer_checks();
$ready = installer_ready($checks);
$release = null;
if ($ready) {
    try {
        $release = installer_latest();
    } catch (Throwable $exception) {
        $error = $error ?: $exception->getMessage();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex">
    <title>Installation de NovaCreneaux</title>
    <script>
    (function () {
        var pref = localStorage.getItem('nc-theme') || 'system';
        var dark = pref === 'dark' || (pref === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
        document.documentElement.setAttribute('data-theme', dark ? 'dark' : 'light');
    })();
    </script>
    <style>
        :root {
            --accent: #efb703; --accent-text: #8a6500; --on-solid: #1a1a1a;
            --page-bg: #eef0f4; --card-bg: #ffffff; --card-border: #e3e6ec; --soft-bg: #f6f7f9;
            --text: #1a1a2e; --text-muted: #6b7280; --ok: #16a34a; --ko: #dc2626;
            --glow-1: rgba(239, 183, 3, .28); --glow-2: rgba(41, 120, 255, .18);
        }
        [data-theme="dark"] {
            --accent-text: #efb703;
            --page-bg: #0f1014; --card-bg: #1b1c21; --card-border: #2c2d34; --soft-bg: #23242a;
            --text: #e5e7eb; --text-muted: #9ca3af; --ok: #22c55e; --ko: #f87171;
            --glow-1: rgba(239, 183, 3, .16); --glow-2: rgba(41, 120, 255, .16);
        }
        * { box-sizing: border-box; }
        body {
            min-height: 100vh; margin: 0; padding: 2.5rem 1rem; color: var(--text); line-height: 1.5;
            font-family: system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif; background: var(--page-bg);
        }
        body::before {
            content: ''; position: fixed; inset: 0; z-index: -1; pointer-events: none;
            background: radial-gradient(40rem 30rem at 0% 0%, var(--glow-1), transparent 70%),
                        radial-gradient(45rem 35rem at 100% 100%, var(--glow-2), transparent 70%);
        }
        main { max-width: 680px; margin: 0 auto; }
        .card {
            background: var(--card-bg); border: 1px solid var(--card-border); border-radius: 1rem;
            box-shadow: 0 1.5rem 3rem rgba(15, 16, 20, .12); padding: 2.5rem 2.75rem;
        }
        .brand { text-align: center; }
        .logo { font-size: 1.9rem; font-weight: 800; letter-spacing: -.02em; color: var(--accent-text); }
        h1 { font-size: 2.4rem; font-weight: 800; margin: .25rem 0 1.5rem; }
        .lead { color: var(--text-muted); margin: 0 0 1.5rem; }
        ul { border: 1px solid var(--card-border); border-radius: .75rem; margin: 0; padding: 0; list-style: none; }
        li { padding: .8rem 1rem; border-top: 1px solid var(--card-border); }
        li:first-child { border-top: 0; }
        .check { display: flex; justify-content: space-between; gap: 1rem; }
        .detail { color: var(--text-muted); font-size: .85rem; word-break: break-all; }
        .yes { color: var(--ok); font-weight: 700; }
        .no { color: var(--ko); font-weight: 700; }
        .hint { margin-top: .4rem; font-size: .85rem; color: var(--text-muted); }
        .notice { padding: .9rem 1rem; border-radius: .75rem; margin: 0 0 1.25rem; }
        .notice.ko { background: color-mix(in srgb, var(--ko) 12%, transparent); color: var(--ko); }
        .notice.info { background: var(--soft-bg); color: var(--text-muted); }
        .actions { display: flex; justify-content: flex-end; margin-top: 2rem; }
        button, .button {
            background: var(--accent); border: 0; border-radius: .5rem; color: var(--on-solid); cursor: pointer;
            font: inherit; font-weight: 600; padding: .65rem 1.4rem; text-decoration: none;
        }
        button:disabled { opacity: .6; cursor: wait; }
        footer { text-align: center; font-size: .8rem; color: var(--text-muted); margin-top: 1.25rem; }
        @media (max-width: 575.98px) {
            body { padding: 1rem .75rem; }
            .card { padding: 1.75rem 1.25rem; }
            h1 { font-size: 1.9rem; }
        }
    </style>
</head>
<body>
<main>
    <div class="card">
        <div class="brand">
            <div class="logo">NovaCreneaux</div>
            <h1>Installation</h1>
        </div>
        <p class="lead">
            Ce fichier installe la dernière version de NovaCreneaux dans ce dossier, puis ouvre l'assistant
            (base de données, nom du site, compte administrateur).
        </p>

        <?php if ($error !== null): ?>
            <div class="notice ko" role="alert"><?= installer_e($error) ?></div>
        <?php endif; ?>

        <ul>
            <?php foreach ($checks as $check): ?>
                <li>
                    <div class="check">
                        <div>
                            <div><?= installer_e($check['name']) ?></div>
                            <div class="detail"><?= installer_e($check['detail']) ?></div>
                        </div>
                        <span class="<?= $check['passed'] ? 'yes' : 'no' ?>"><?= $check['passed'] ? 'OK' : 'À corriger' ?></span>
                    </div>
                    <?php if (!$check['passed']): ?>
                        <div class="hint"><?= installer_e($check['hint']) ?></div>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>

        <?php if ($release !== null): ?>
            <form method="post" class="actions" data-install>
                <button type="submit">Installer la version <?= installer_e($release['version']) ?></button>
            </form>
        <?php else: ?>
            <div class="actions"><a class="button" href="">Vérifier de nouveau</a></div>
        <?php endif; ?>
    </div>
    <footer>NovaCreneaux · logiciel libre sous licence MIT · archive vérifiée par sa signature</footer>
</main>
<script>
var form = document.querySelector('[data-install]');
if (form) {
    form.addEventListener('submit', function () {
        var button = form.querySelector('button');
        button.disabled = true;
        button.textContent = 'Téléchargement et installation… (une à deux minutes)';
    });
}
</script>
</body>
</html>
<?php } // namespace
