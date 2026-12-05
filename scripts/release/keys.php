<?php
/**
 * Genere une paire de cles de signature des mises a jour (a lancer une seule fois par paire).
 *   php scripts/release/keys.php           paire ed25519 : config/nova.php 'update_public_key', secret GitHub UPDATE_SIGNING_KEY
 *                                          (extensions : 'plugins.public_key', secret PLUGIN_SIGNING_KEY du catalogue)
 *   php scripts/release/keys.php --mldsa   paire ML-DSA-65 : 'update_public_key_mldsa', secret GitHub UPDATE_SIGNING_KEY_MLDSA
 * Secret GitHub : Settings > Secrets and variables > Actions. Ne partagez la cle secrete avec personne, ne la commitez jamais.
 * Une nouvelle paire remplace l'ancienne : les sites deja installes refuseraient les archives signees avec elle.
 */
require __DIR__ . '/mldsa.php';

use App\Services\Update\MlDsaSignature;

if (in_array('--mldsa', $argv, true)) {
    $pair = MlDsaSignature::keypair();
    [$public, $secret, $config, $github] = [$pair['public'], $pair['secret'], 'update_public_key_mldsa', 'UPDATE_SIGNING_KEY_MLDSA'];
} else {
    $pair = sodium_crypto_sign_keypair();
    [$public, $secret, $config, $github] = [base64_encode(sodium_crypto_sign_publickey($pair)), base64_encode(sodium_crypto_sign_secretkey($pair)), 'update_public_key', 'UPDATE_SIGNING_KEY'];
}

echo "Cle publique (config/nova.php, '{$config}') :\n{$public}\n\n";
echo "Cle secrete (secret GitHub {$github}, a garder confidentielle) :\n{$secret}\n";
