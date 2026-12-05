<?php

/**
 * Inventaire de tout ce qui est livre avec le site et verification des failles connues.
 *
 *   php scripts/audit-composants.php           failles connues (paquets PHP de composer.lock, bibliotheques de third-party.json)
 *   php scripts/audit-composants.php --liste   inventaire complet : nom, version, emplacement
 *
 * PHP : `composer audit` sur composer.lock (paquets de production). Navigateur : chaque bibliotheque de third-party.json
 * est declaree a sa version exacte dans un projet npm temporaire, puis `npm audit` (base des failles de GitHub). Une
 * faille acceptee dans third-party.json (accepted : identifiant => raison) est affichee avec sa raison sans faire echouer.
 * Code de sortie : 0 si rien a corriger, 1 sinon. Utilise par le workflow audit.yml (chaque envoi, chaque lundi).
 */

$root = dirname(__DIR__);
$inventory = json_decode((string) file_get_contents("{$root}/third-party.json"), true)['components'];

if (in_array('--liste', $argv, true)) {
    $packages = json_decode((string) file_get_contents("{$root}/composer.lock"), true)['packages'];
    echo "Paquets PHP (composer.lock, production) : " . count($packages) . "\n";
    foreach ($packages as $package) {
        printf("  %-42s %s\n", $package['name'], ltrim($package['version'], 'v'));
    }
    echo "\nBibliotheques du navigateur (third-party.json) : " . count($inventory) . "\n";
    foreach ($inventory as $component) {
        printf("  %-50s %-9s %s\n", $component['name'], $component['version'], $component['location']);
    }
    exit(0);
}

echo "== Paquets PHP (composer audit)\n";
passthru('cd ' . escapeshellarg($root) . ' && composer audit --locked --no-dev --no-interaction 2>&1', $phpStatus);

echo "\n== Bibliotheques du navigateur (npm audit)\n";
$problems = npmProblems($inventory);
foreach ($problems['accepted'] as $line) {
    echo "  acceptee : {$line}\n";
}
foreach ($problems['open'] as $line) {
    echo "  A CORRIGER : {$line}\n";
}
if ($problems['open'] === [] && $problems['error'] === null) {
    echo "  Aucune faille a corriger (" . count($inventory) . " bibliotheques).\n";
}
if ($problems['error'] !== null) {
    echo "  Verification impossible : {$problems['error']}\n";
}

exit($phpStatus === 0 && $problems['open'] === [] && $problems['error'] === null ? 0 : 1);

/**
 * Failles des bibliotheques, rattachees a leur ligne de l'inventaire. Chaque bibliotheque est declaree sous un alias
 * (nc-<id>) : deux copies d'une meme bibliotheque (DOMPurify dans TinyMCE et dans Swagger UI) restent distinctes.
 *
 * @return array{open: list<string>, accepted: list<string>, error: ?string}
 */
function npmProblems(array $inventory): array
{
    $dir = sys_get_temp_dir() . '/nc-audit-' . bin2hex(random_bytes(4));
    mkdir($dir);
    $byAlias = [];
    $dependencies = [];
    foreach ($inventory as $component) {
        $byAlias['nc-' . $component['id']] = $component;
        $dependencies['nc-' . $component['id']] = "npm:{$component['npm']}@{$component['version']}";
    }
    file_put_contents("{$dir}/package.json", json_encode(['private' => true, 'dependencies' => $dependencies], JSON_PRETTY_PRINT));
    exec('cd ' . escapeshellarg($dir) . ' && npm install --package-lock-only --ignore-scripts --no-audit --no-fund 2>&1', $output, $status);
    $report = $status === 0 ? json_decode((string) shell_exec('cd ' . escapeshellarg($dir) . ' && npm audit --json 2>/dev/null'), true) : null;
    exec('rm -rf ' . escapeshellarg($dir));
    if (! is_array($report) || ! isset($report['vulnerabilities'])) {
        return ['open' => [], 'accepted' => [], 'error' => $status === 0 ? 'reponse de npm audit illisible' : 'npm install a echoue (' . implode(' ', array_slice($output, -1)) . ')'];
    }

    $result = ['open' => [], 'accepted' => [], 'error' => null];
    foreach ($report['vulnerabilities'] as $vulnerability) {
        foreach ($vulnerability['via'] as $advisory) {
            if (! is_array($advisory)) {
                continue; // faille d'une dependance, comptee avec elle
            }
            $id = basename((string) $advisory['url']);
            foreach ($vulnerability['nodes'] as $node) {
                $component = $byAlias[basename($node)] ?? null;
                // npm regroupe les copies d'une meme bibliotheque : la faille ne vaut que pour les versions qu'elle touche
                if ($component !== null && ! inRange($component['version'], (string) ($advisory['range'] ?? ''))) {
                    continue;
                }
                $where = $component ? "{$component['name']} {$component['version']}" : "{$vulnerability['name']} (dependance)";
                $line = "{$where} : {$advisory['title']} ({$advisory['severity']}, {$id})";
                $reason = $component['accepted'][$id] ?? null;
                $reason === null ? $result['open'][] = $line : $result['accepted'][] = "{$line}\n      raison : {$reason}";
            }
        }
    }

    return $result;
}

/** La version est dans la plage d'une faille (forme npm : « <3.5.0 », « >=3.4.4 <=3.4.16 », alternatives « || »). */
function inRange(string $version, string $range): bool
{
    foreach (explode('||', $range) as $alternative) {
        $all = true;
        foreach (preg_split('/\s+/', trim($alternative), -1, PREG_SPLIT_NO_EMPTY) as $comparator) {
            if (! preg_match('/^(<=|>=|<|>|=)?v?(\d+(?:\.\d+)*)/', $comparator, $m) || ! version_compare($version, $m[2], $m[1] ?: '==')) {
                $all = false;
                break;
            }
        }
        if ($all) {
            return true;
        }
    }

    return false;
}
