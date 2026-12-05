<?php
/**
 * Seconde signature des mises a jour (ML-DSA-65, App\Services\Update\MlDsaSignature). A part de lib.php : elle demande
 * les dependances du site (composer install), que le workflow du catalogue des extensions n'installe pas.
 */
require_once __DIR__ . '/lib.php';
require_once __DIR__ . '/../../vendor/autoload.php';

use App\Services\Update\MlDsaSignature;

/** Signature ecrite dans {zip}.mldsa.sig (base64). */
function release_sign_mldsa(string $zipPath, string $secretKeyBase64): string
{
    $signature = MlDsaSignature::sign($zipPath, $secretKeyBase64);
    file_put_contents($zipPath . MlDsaSignature::EXTENSION, $signature . "\n");

    return $signature;
}

function release_verify_mldsa(string $zipPath, string $publicKeyBase64): bool
{
    return MlDsaSignature::verify($zipPath, (string) @file_get_contents($zipPath . MlDsaSignature::EXTENSION), $publicKeyBase64);
}
