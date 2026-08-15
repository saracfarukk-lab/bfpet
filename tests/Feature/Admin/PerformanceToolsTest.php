<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Media;
use App\Models\PageSpeedAudit;
use App\Models\User;
use App\Services\Performance\MediaImageOptimizer;
use App\Services\Performance\PageSpeedInsightsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PerformanceToolsTest extends TestCase
{
    use RefreshDatabase;

    public function test_image_optimizer_creates_webp_derivative(): void
    {
        if (! function_exists('imagewebp')) {
            $this->markTestSkipped('GD WebP yok');
        }

        Storage::fake('media');

        $img = imagecreatetruecolor(40, 30);
        imagefilledrectangle($img, 0, 0, 39, 29, imagecolorallocate($img, 16, 16, 68));
        ob_start();
        imagejpeg($img, null, 90);
        $binary = ob_get_clean();
        imagedestroy($img);

        Storage::disk('media')->put('2026/08/test-opt.jpg', $binary);

        $media = Media::factory()->create([
            'disk' => 'media',
            'path' => '2026/08/test-opt.jpg',
            'filename' => 'test-opt.jpg',
            'mime_type' => 'image/jpeg',
            'size' => strlen($binary),
            'width' => 40,
            'height' => 30,
            'sizes' => null,
        ]);

        $this->assertTrue(app(MediaImageOptimizer::class)->optimize($media->fresh()));

        $media->refresh();
        $this->assertNotEmpty($media->sizes['webp'] ?? null);
        Storage::disk('media')->assertExists('2026/08/test-opt.webp');
    }

    public function test_pagespeed_run_persists_audit_when_configured(): void
    {
        config([
            'kosar.pagespeed.api_key' => 'test-key',
            'kosar.pagespeed.audit_base_url' => 'https://kosargrup.com',
        ]);

        Http::fake([
            'www.googleapis.com/*' => Http::response([
                'lighthouseResult' => [
                    'categories' => ['performance' => ['score' => 0.87]],
                    'audits' => [
                        'largest-contentful-paint' => ['numericValue' => 2100],
                        'first-contentful-paint' => ['numericValue' => 900],
                        'cumulative-layout-shift' => ['numericValue' => 0.05],
                        'total-blocking-time' => ['numericValue' => 120],
                        'speed-index' => ['numericValue' => 1800],
                    ],
                ],
            ], 200),
        ]);

        $user = User::factory()->superAdmin()->create();

        $this->actingAs($user)
            ->post(route('admin.performance.pagespeed.run'), [
                'page_key' => 'home',
                'strategy' => 'mobile',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('page_speed_audits', [
            'page_key' => 'home',
            'strategy' => 'mobile',
            'performance_score' => 87,
        ]);

        $this->assertTrue(PageSpeedInsightsService::isConfigured());
        $this->assertSame(1, PageSpeedAudit::query()->count());
    }

    public function test_performance_pages_render_for_admin(): void
    {
        $user = User::factory()->superAdmin()->create();

        $this->actingAs($user)->get(route('admin.performance.images'))->assertOk();
        $this->actingAs($user)->get(route('admin.performance.pagespeed'))->assertOk();
    }
}
