<?php

declare(strict_types=1);

namespace Tests\Feature\Import;

use App\Models\Media;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LegacyMediaSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_files_are_copied_from_a_local_source_without_rewriting_urls(): void
    {
        $relative = '2025/12/phpunit-ksv-500.png';
        $sourceRoot = storage_path('app/legacy-media-test');
        $sourceFile = $sourceRoot.'/'.$relative;
        if (! is_dir(dirname($sourceFile))) {
            mkdir(dirname($sourceFile), 0775, true);
        }
        file_put_contents($sourceFile, 'png-bytes');

        config(['kosar.legacy_media.source_path' => $sourceRoot]);
        $media = Media::factory()->legacy($relative)->create();

        $this->artisan('kosar:sync-legacy-media')->assertSuccessful();

        $destination = public_path('wp-content/uploads/'.$relative);
        $this->assertFileExists($destination);
        $this->assertSame('/wp-content/uploads/'.$relative, $media->url());

        @unlink($destination);
        @unlink($sourceFile);
        @rmdir(dirname($sourceFile));
        @rmdir($sourceRoot);
    }

    public function test_missing_files_can_be_fetched_from_the_live_host_as_get_only(): void
    {
        $relative = '2025/12/phpunit-live-ksv.png';
        Media::factory()->legacy($relative)->create();

        Http::fake([
            'https://kosargrup.com/wp-content/uploads/'.$relative => Http::response('live-png', 200),
        ]);

        $this->artisan('kosar:sync-legacy-media', ['--from-live' => true])->assertSuccessful();

        $destination = public_path('wp-content/uploads/'.$relative);
        $this->assertFileExists($destination);
        $this->assertSame('live-png', (string) file_get_contents($destination));
        Http::assertSentCount(1);

        @unlink($destination);
    }

    public function test_registered_responsive_derivatives_are_synced_with_the_original(): void
    {
        $relative = '2025/12/phpunit-responsive.png';
        $derivative = 'phpunit-responsive-300x300.png';
        $sourceRoot = storage_path('app/legacy-media-responsive-test');
        $sourceDirectory = $sourceRoot.'/2025/12';
        if (! is_dir($sourceDirectory)) {
            mkdir($sourceDirectory, 0775, true);
        }
        file_put_contents($sourceRoot.'/'.$relative, 'original');
        file_put_contents($sourceDirectory.'/'.$derivative, 'small');

        config(['kosar.legacy_media.source_path' => $sourceRoot]);
        $media = Media::factory()->legacy($relative)->create([
            'width' => 1200,
            'sizes' => [
                'medium' => ['file' => $derivative, 'width' => 300, 'height' => 300],
            ],
        ]);

        $this->artisan('kosar:sync-legacy-media')->assertSuccessful();

        $this->assertFileExists(public_path('wp-content/uploads/'.$relative));
        $this->assertFileExists(public_path('wp-content/uploads/2025/12/'.$derivative));
        $this->assertStringContainsString($derivative.' 300w', (string) $media->srcset());
        $this->assertStringContainsString($relative.' 1200w', (string) $media->srcset());

        @unlink(public_path('wp-content/uploads/'.$relative));
        @unlink(public_path('wp-content/uploads/2025/12/'.$derivative));
        @unlink($sourceRoot.'/'.$relative);
        @unlink($sourceDirectory.'/'.$derivative);
        @rmdir($sourceDirectory);
        @rmdir($sourceRoot.'/2025');
        @rmdir($sourceRoot);
    }
}
