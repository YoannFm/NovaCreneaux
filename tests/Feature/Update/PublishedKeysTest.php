<?php

namespace Tests\Feature\Update;

use App\Services\Update\MlDsaSignature;
use App\Services\Update\SignatureVerifier;
use Tests\TestCase;

/** Une cle mal recopiee dans config/nova.php desactiverait les mises a jour de tous les sites qui installent cette version. */
class PublishedKeysTest extends TestCase
{
    public function test_the_committed_public_keys_are_valid(): void
    {
        $config = require base_path('config/nova.php');

        $this->assertTrue((new SignatureVerifier)->isConfigured($config['update_public_key']), 'update_public_key');
        $this->assertTrue(MlDsaSignature::isPublicKey($config['update_public_key_mldsa']), 'update_public_key_mldsa');
        $this->assertTrue((new SignatureVerifier)->isConfigured($config['plugins']['public_key']), 'plugins.public_key');
    }
}
