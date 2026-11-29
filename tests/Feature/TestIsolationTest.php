<?php

namespace Tests\Feature;

use App\Services\Backup\BackupManager;
use App\Services\InstallationState;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Les tests n'ecrivent jamais dans les fichiers du site de la copie de travail (Tests\TestCase). */
class TestIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_lock_logo_and_backups_live_in_a_temporary_folder_of_the_test(): void
    {
        $temp = sys_get_temp_dir() . '/';
        $this->assertStringStartsWith($temp, app(InstallationState::class)->lockPath());
        $this->assertStringStartsWith($temp, (string) config('nova.logo_directory'));
        $this->assertStringStartsWith($temp, (string) config('nova.backups.directory'));
        $this->assertStringStartsWith($temp, (string) config('nova.documents.images_directory'));
    }

    public function test_a_backup_made_during_a_test_never_reaches_the_backups_of_the_site(): void
    {
        $site = storage_path('app/database-backups');
        $before = glob("{$site}/*") ?: [];

        $backup = app(BackupManager::class)->create(BackupManager::MANUAL);

        $this->assertStringStartsWith((string) config('nova.backups.directory'), app(BackupManager::class)->path($backup['name']));
        $this->assertSame($before, glob("{$site}/*") ?: []);
    }
}
