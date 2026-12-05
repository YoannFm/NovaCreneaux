<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * third-party.json (bibliotheques du navigateur) et THIRD-PARTY-NOTICES.md (licences) disent la verite sur ce qui est
 * livre : sans cela, la verification des failles connues (scripts/audit-composants.php) porterait sur de fausses versions.
 */
class ThirdPartyInventoryTest extends TestCase
{
    private function root(): string
    {
        return dirname(__DIR__, 2);
    }

    /** @return list<array<string, mixed>> */
    private function inventory(): array
    {
        return json_decode((string) file_get_contents($this->root() . '/third-party.json'), true)['components'];
    }

    public function test_every_version_is_proven_by_the_delivered_files(): void
    {
        $lock = json_decode((string) file_get_contents($this->root() . '/package-lock.json'), true)['packages'];
        $ids = [];
        foreach ($this->inventory() as $component) {
            $this->assertArrayNotHasKey($component['id'], $ids, "Identifiant en double : {$component['id']}");
            $ids[$component['id']] = true;
            $proof = $component['proof'] ?? null;
            if ($proof === null) {
                $this->assertNotEmpty($component['note'] ?? null, "{$component['name']} : ni preuve de version, ni raison (note)");
            } elseif (isset($proof['lock'])) {
                $this->assertSame($component['version'], $lock[$proof['lock']]['version'] ?? null, "{$component['name']} : version differente de package-lock.json");
            } else {
                $text = str_replace('{version}', $component['version'], $proof['text']);
                $this->assertStringContainsString($text, (string) file_get_contents($this->root() . '/' . $proof['file']), "{$component['name']} : « {$text} » absent de {$proof['file']}");
            }
        }
    }

    public function test_the_licence_list_matches_what_is_delivered(): void
    {
        $notices = (string) file_get_contents($this->root() . '/THIRD-PARTY-NOTICES.md');
        foreach (json_decode((string) file_get_contents($this->root() . '/composer.lock'), true)['packages'] as $package) {
            $this->assertStringContainsString("| `{$package['name']}` | {$package['version']} |", $notices, "THIRD-PARTY-NOTICES.md : {$package['name']} {$package['version']}");
        }
        foreach ($this->inventory() as $component) {
            // Les dependances d'une meme bibliotheque partagent une ligne (« 4.0.8, 4.1.2, 4.1.1 ») : la version, seule, dans un tableau
            $this->assertMatchesRegularExpression('/^\|.*[| ,]' . preg_quote($component['version'], '/') . '[,| ]/m', $notices, "THIRD-PARTY-NOTICES.md : {$component['name']} {$component['version']}");
        }
    }
}
