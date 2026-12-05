<?php
/** Verifie les signatures avec les cles publiques commitees dans config/nova.php : empeche de publier avec une mauvaise cle secrete. */
require __DIR__ . '/mldsa.php';

$zip = $argv[1] ?? '';
$root = realpath(__DIR__ . '/../..');
if (!is_file($zip) || !release_verify($zip, release_config_string($root, 'update_public_key'))) {
    fwrite(STDERR, "Signature invalide : la cle secrete ne correspond pas a la cle publique de config/nova.php.\n");
    exit(1);
}
$mldsa = release_config_string($root, 'update_public_key_mldsa');
if ($mldsa !== '' && !release_verify_mldsa($zip, $mldsa)) {
    fwrite(STDERR, "Signature ML-DSA absente ou invalide : la cle secrete ne correspond pas a 'update_public_key_mldsa' de config/nova.php.\n");
    exit(1);
}
echo $mldsa !== '' ? "Signatures ed25519 et ML-DSA valides.\n" : "Signature valide.\n";
