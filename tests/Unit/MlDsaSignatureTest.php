<?php

namespace Tests\Unit;

use App\Services\Update\MlDsaSignature;
use ParagonIE\PQCrypto\Compat;
use PHPUnit\Framework\TestCase;

class MlDsaSignatureTest extends TestCase
{
    private string $file;
    private array $pair;

    protected function setUp(): void
    {
        $this->file = tempnam(sys_get_temp_dir(), 'mldsa');
        file_put_contents($this->file, 'contenu de l\'archive');
        $this->pair = MlDsaSignature::keypair();
    }

    protected function tearDown(): void
    {
        @unlink($this->file);
    }

    public function test_a_signature_is_verified_with_the_matching_public_key(): void
    {
        $signature = MlDsaSignature::sign($this->file, $this->pair['secret']);

        $this->assertTrue(MlDsaSignature::isPublicKey($this->pair['public']));
        $this->assertTrue(MlDsaSignature::verify($this->file, $signature . "\n", $this->pair['public']));
        $this->assertFalse(MlDsaSignature::verify($this->file, $signature, MlDsaSignature::keypair()['public']));
    }

    public function test_a_modified_file_is_refused(): void
    {
        $signature = MlDsaSignature::sign($this->file, $this->pair['secret']);
        file_put_contents($this->file, 'contenu de l\'archive modifie');

        $this->assertFalse(MlDsaSignature::verify($this->file, $signature, $this->pair['public']));
    }

    public function test_a_signature_made_for_another_purpose_is_refused(): void
    {
        // Meme cle, meme empreinte, mais sans le contexte des mises a jour
        $signature = Compat::mldsa65_sign(base64_decode($this->pair['secret']), hash_file('sha512', $this->file, true))->bytes();

        $this->assertFalse(MlDsaSignature::verify($this->file, base64_encode($signature), $this->pair['public']));
    }

    public function test_malformed_inputs_are_refused_without_error(): void
    {
        $signature = MlDsaSignature::sign($this->file, $this->pair['secret']);

        foreach (['', 'pas du base64 !', base64_encode('trop court'), base64_encode(str_repeat("\0", 3309))] as $bad) {
            $this->assertFalse(MlDsaSignature::verify($this->file, $bad, $this->pair['public']));
        }
        $this->assertFalse(MlDsaSignature::verify($this->file, $signature, 'cle invalide'));
        $this->assertFalse(MlDsaSignature::verify($this->file . '-absent', $signature, $this->pair['public']));
        $this->assertFalse(MlDsaSignature::isPublicKey(''));
    }

    public function test_an_invalid_secret_key_is_refused(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        MlDsaSignature::sign($this->file, base64_encode('trop courte'));
    }
}
