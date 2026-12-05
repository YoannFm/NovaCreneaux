<?php
/**
 * UPDATE_SIGNING_KEY=<cle secrete> [UPDATE_SIGNING_KEY_MLDSA=<cle secrete>] php scripts/release/sign.php dist/novacreneaux-1.0.0.zip
 * Signature ed25519 ({zip}.sig), plus la signature ML-DSA ({zip}.mldsa.sig) des que config/nova.php a une cle
 * 'update_public_key_mldsa' : les sites qui ont cette cle refusent une archive sans elle.
 */
require __DIR__ . '/mldsa.php';

$zip = $argv[1] ?? '';
$key = getenv('UPDATE_SIGNING_KEY');
if (!is_file($zip) || !$key) {
    fwrite(STDERR, "Usage : UPDATE_SIGNING_KEY=... php scripts/release/sign.php archive.zip (secret UPDATE_SIGNING_KEY absent ?)\n");
    exit(1);
}
$postQuantum = release_config_string(realpath(__DIR__ . '/../..'), 'update_public_key_mldsa') !== '';
$postQuantumKey = getenv('UPDATE_SIGNING_KEY_MLDSA');
if ($postQuantum && !$postQuantumKey) {
    fwrite(STDERR, "config/nova.php a une cle 'update_public_key_mldsa' : le secret UPDATE_SIGNING_KEY_MLDSA est obligatoire.\n");
    exit(1);
}

release_sign($zip, $key);
echo "Signature ecrite : {$zip}.sig\n";
if ($postQuantum) {
    release_sign_mldsa($zip, $postQuantumKey);
    echo "Signature ML-DSA ecrite : {$zip}.mldsa.sig\n";
}
