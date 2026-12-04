<?php

namespace Tests\Unit;

use App\Documents\Blocks;
use App\Documents\DocumentStyle;
use App\Documents\EditorSchema;
use PHPUnit\Framework\TestCase;

/** L'editeur des modeles explique chaque bloc et chaque groupe de reglages : un ajout sans explication est signale. */
class EditorHelpTest extends TestCase
{
    public function test_every_block_explains_what_it_does(): void
    {
        foreach (Blocks::TYPES as $key => $block) {
            $this->assertNotSame('', trim($block['help'] ?? ''), "Bloc « {$key} » sans explication (help)");
        }
    }

    public function test_every_group_of_settings_is_explained(): void
    {
        $groups = ['Contenu'];
        foreach (Blocks::COMMON as $field) {
            $groups[] = $field[3];
        }
        foreach (DocumentStyle::FIELDS as $field) {
            $groups[] = $field[4];
        }
        foreach (array_unique($groups) as $group) {
            $this->assertArrayHasKey($group, EditorSchema::GROUP_HELP, "Groupe « {$group} » sans explication (EditorSchema::GROUP_HELP)");
        }
    }
}
