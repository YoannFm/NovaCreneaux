<?php

namespace App\Services\Update;

use ParagonIE\PQCrypto\Compat;

/**
 * Seconde signature des archives de mise a jour, en ML-DSA-65 (FIPS 204), resistante a un ordinateur quantique.
 * Elle s'ajoute a la signature ed25519 : une archive n'est installee que si les deux sont valides.
 *
 * Signe l'empreinte SHA-512 de l'archive (la bibliotheque, en PHP pur, serait lente sur une archive entiere),
 * avec un contexte propre aux mises a jour : une signature faite pour autre chose n'est jamais acceptee ici.
 * Sans Laravel : les scripts de publication (scripts/release) l'utilisent aussi.
 */
final class MlDsaSignature
{
    /** Fichier de la signature, a cote de l'archive et dans la release : novacreneaux-X.Y.Z.zip.mldsa.sig */
    public const EXTENSION = '.mldsa.sig';

    public const PUBLIC_KEY_BYTES = 1952;

    private const SECRET_KEY_BYTES = 32;

    private const SIGNATURE_BYTES = 3309;

    private const CONTEXT = 'novacreneaux-update';

    public static function isPublicKey(?string $publicKeyBase64): bool
    {
        return strlen((string) base64_decode(trim((string) $publicKeyBase64), true)) === self::PUBLIC_KEY_BYTES;
    }

    /** @return array{public: string, secret: string} cles en base64 (la secrete est la graine de 32 octets) */
    public static function keypair(): array
    {
        $pair = Compat::mldsa65_keygen();

        return [
            'public' => base64_encode($pair['verificationKey']->bytes()),
            'secret' => base64_encode($pair['signingKey']->bytes()),
        ];
    }

    /** Signature de $file en base64. */
    public static function sign(string $file, string $secretKeyBase64): string
    {
        $secret = base64_decode(trim($secretKeyBase64), true);
        if ($secret === false || strlen($secret) !== self::SECRET_KEY_BYTES) {
            throw new \InvalidArgumentException('Cle secrete ML-DSA invalide (base64 de 32 octets attendu).');
        }

        return base64_encode(Compat::mldsa65_sign($secret, self::digest($file), self::CONTEXT)->bytes());
    }

    public static function verify(string $file, string $signatureBase64, string $publicKeyBase64): bool
    {
        $signature = base64_decode(trim($signatureBase64), true);
        if (!self::isPublicKey($publicKeyBase64) || $signature === false || strlen($signature) !== self::SIGNATURE_BYTES || !is_file($file)) {
            return false;
        }

        try {
            return Compat::mldsa65_verify(base64_decode(trim($publicKeyBase64), true), $signature, self::digest($file), self::CONTEXT);
        } catch (\Throwable) {
            return false; // signature mal formee
        }
    }

    private static function digest(string $file): string
    {
        $digest = hash_file('sha512', $file, true);
        if ($digest === false) {
            throw new \RuntimeException("Lecture impossible : {$file}");
        }

        return $digest;
    }
}
