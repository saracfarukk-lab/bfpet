<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\User;
use App\Support\Auth\Permissions;
use App\Support\SiteBackupManager;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Tests\TestCase;
use ZipArchive;

class SiteBackupTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        File::ensureDirectoryExists(storage_path('app/private/site-backups'));
        File::cleanDirectory(storage_path('app/private/site-backups'));
    }

    public function test_site_backups_require_super_admin(): void
    {
        $user = User::factory()
            ->withPermissions([Permissions::DASHBOARD_VIEW, Permissions::SETTINGS_MANAGE])
            ->create();

        $this->actingAs($user)
            ->get(route('admin.site-backups.index'))
            ->assertForbidden();
    }

    public function test_super_admin_can_view_and_import_valid_backup(): void
    {
        $user = User::factory()->superAdmin()->create();
        $zipPath = $this->makeValidBackupZip('fixture-backup.zip');

        $this->actingAs($user)
            ->get(route('admin.site-backups.index'))
            ->assertOk()
            ->assertSee('Site yedekleri', false);

        $this->actingAs($user)
            ->post(route('admin.site-backups.upload'), [
                'backup_file' => new UploadedFile($zipPath, 'fixture-backup.zip', 'application/zip', null, true),
            ])
            ->assertRedirect();

        $backups = app(SiteBackupManager::class)->backups();
        $this->assertNotEmpty($backups);
        $this->assertSame(SiteBackupManager::TYPE, $backups[0]['manifest']['type'] ?? null);

        $name = $backups[0]['name'];

        $this->actingAs($user)
            ->delete(route('admin.site-backups.destroy'), [
                'file' => $name,
                'confirm_delete' => '1',
            ])
            ->assertRedirect();

        $this->assertFalse(
            collect(app(SiteBackupManager::class)->backups())->contains(fn (array $b): bool => $b['name'] === $name)
        );
    }

    public function test_invalid_zip_is_rejected(): void
    {
        $user = User::factory()->superAdmin()->create();
        $tmp = storage_path('app/private/bad-backup.zip');
        $zip = new ZipArchive;
        $zip->open($tmp, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString('readme.txt', 'not a backup');
        $zip->close();

        $this->actingAs($user)
            ->post(route('admin.site-backups.upload'), [
                'backup_file' => new UploadedFile($tmp, 'bad-backup.zip', 'application/zip', null, true),
            ])
            ->assertRedirect()
            ->assertSessionHas('error');
    }

    private function makeValidBackupZip(string $name): string
    {
        $path = storage_path('app/private/'.$name);
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $zip->addFromString(SiteBackupManager::MANIFEST, json_encode([
            'type' => SiteBackupManager::TYPE,
            'version' => 1,
            'created_at' => now()->toDateTimeString(),
            'database' => ['entry' => SiteBackupManager::DATABASE_ENTRY],
            'storage' => ['file_count' => 0],
            'media' => ['included' => false, 'file_count' => 0],
        ], JSON_UNESCAPED_UNICODE));
        $zip->addFromString(SiteBackupManager::DATABASE_ENTRY, "-- empty dump\n");
        $zip->close();

        return $path;
    }
}
