<?php

declare(strict_types=1);

namespace Tests\Feature\Seo;

use App\Models\Media;
use App\Models\Post;
use App\Models\Redirect;
use App\Models\SeoBaseline;
use App\Services\Media\LegacyMediaAuditor;
use App\Services\Seo\RedirectGraphAuditor;
use App\Services\Seo\SeoPathManifest;
use App\Services\Seo\SeoSnapshotCapturer;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SeoReleaseGateTest extends TestCase
{
    use RefreshDatabase;

    public function test_snapshot_command_manually_follows_redirects_and_is_idempotent(): void
    {
        Http::preventStrayRequests();
        Http::fake([
            'https://candidate.test/' => Http::response('', 301, ['Location' => '/home/']),
            'https://candidate.test/home/' => Http::response($this->html(), 200),
            '*' => Http::response($this->html(), 200),
        ]);

        $this->artisan('kosar:seo-snapshot laravel --base=https://candidate.test')->assertSuccessful();
        $count = SeoBaseline::query()->count();
        SeoBaseline::query()->create([
            'snapshot' => SeoBaseline::SNAPSHOT_LARAVEL,
            'path' => '/stale/',
        ]);
        $this->artisan('kosar:seo-snapshot laravel --base=https://candidate.test')->assertSuccessful();

        $this->assertSame($count, SeoBaseline::query()->count());
        $this->assertDatabaseMissing('seo_baselines', [
            'snapshot' => SeoBaseline::SNAPSHOT_LARAVEL,
            'path' => '/stale/',
        ]);
        $snapshot = SeoBaseline::query()->where('path', '/')->firstOrFail();
        $this->assertSame(301, $snapshot->http_status);
        $this->assertSame(200, $snapshot->final_http_status);
        $this->assertSame('https://candidate.test/home/', $snapshot->final_url);
        $this->assertSame(1, $snapshot->redirect_count);
        $this->assertSame('Candidate page', $snapshot->title);
        $this->assertSame(['BreadcrumbList', 'Product'], $snapshot->schema_types);
        $this->assertCount(1, $snapshot->images);
    }

    public function test_compare_command_passes_equivalent_snapshots(): void
    {
        $this->baseline(SeoBaseline::SNAPSHOT_LIVE);
        $this->baseline(SeoBaseline::SNAPSHOT_LARAVEL);

        $this->artisan('kosar:seo-compare')
            ->expectsOutputToContain('SEO release gate passed')
            ->assertSuccessful();
    }

    public function test_snapshot_capture_detects_redirect_loop(): void
    {
        Http::fake([
            'https://loop.test/a/' => Http::response('', 301, ['Location' => '/b/']),
            'https://loop.test/b/' => Http::response('', 301, ['Location' => '/a/']),
        ]);

        $snapshot = app(SeoSnapshotCapturer::class)->fetch('https://loop.test', '/a/');

        $this->assertSame('redirect_loop', $snapshot['redirect_error']);
        $this->assertSame(2, $snapshot['redirect_count']);
    }

    public function test_default_manifest_includes_legacy_pretty_pagination(): void
    {
        config(['kosar.storefront.posts_per_page' => 2]);
        Post::factory()->count(3)->create();

        $this->assertContains('/blog/page/2/', app(SeoPathManifest::class)->paths());
    }

    public function test_compare_command_fails_for_critical_regression(): void
    {
        $this->baseline(SeoBaseline::SNAPSHOT_LIVE);
        $this->baseline(SeoBaseline::SNAPSHOT_LARAVEL, [
            'http_status' => 404,
            'final_http_status' => 404,
            'title' => null,
            'canonical' => null,
            'h1_count' => 0,
            'robots' => 'noindex, follow',
        ]);

        $this->artisan('kosar:seo-compare')
            ->expectsOutputToContain('Release blocked')
            ->assertFailed();
    }

    public function test_new_paths_require_an_explicit_allowlist(): void
    {
        $this->baseline(SeoBaseline::SNAPSHOT_LIVE);
        $this->baseline(SeoBaseline::SNAPSHOT_LARAVEL);
        $this->baseline(SeoBaseline::SNAPSHOT_LARAVEL, [], '/intentional/');

        $this->artisan('kosar:seo-compare')->assertFailed();
        $this->artisan('kosar:seo-compare --allow-new=/intentional/')->assertSuccessful();
    }

    public function test_intentional_redirects_require_a_dedicated_allowlist(): void
    {
        $this->baseline(SeoBaseline::SNAPSHOT_LIVE);
        $this->baseline(SeoBaseline::SNAPSHOT_LARAVEL, [
            'http_status' => 301,
            'final_http_status' => 200,
            'redirect_count' => 1,
            'final_url' => 'https://example.test/hedef/',
        ]);

        $this->artisan('kosar:seo-compare')->assertFailed();
        $this->artisan('kosar:seo-compare --allow-redirected=/')->assertSuccessful();
    }

    public function test_redirect_graph_detects_self_targets_chains_and_loops(): void
    {
        Redirect::query()->create(['source_path' => '/self/', 'target_path' => '/self/']);
        Redirect::query()->create(['source_path' => '/a/', 'target_path' => '/b/']);
        Redirect::query()->create(['source_path' => '/b/', 'target_path' => '/c/']);
        Redirect::query()->create(['source_path' => '/c/', 'target_path' => '/a/']);

        $types = collect(app(RedirectGraphAuditor::class)->audit())->pluck('type');

        $this->assertTrue($types->contains('self'));
        $this->assertTrue($types->contains('chain'));
        $this->assertTrue($types->contains('loop'));
    }

    public function test_legacy_media_audit_reports_missing_destination_without_mutation(): void
    {
        $media = Media::factory()->legacy('2099/01/not-there.jpg')->create();

        $result = app(LegacyMediaAuditor::class)->audit();

        $this->assertSame(1, $result['checked']);
        $this->assertSame($media->id, $result['missing'][0]['id']);
        $this->assertFileDoesNotExist($result['missing'][0]['destination']);
    }

    public function test_legacy_media_audit_checks_registered_responsive_derivatives(): void
    {
        $relative = '2099/01/audit-original.jpg';
        $original = public_path('wp-content/uploads/'.$relative);
        if (! is_dir(dirname($original))) {
            mkdir(dirname($original), 0775, true);
        }
        file_put_contents($original, 'original');

        Media::factory()->legacy($relative)->create([
            'sizes' => [
                'medium' => ['file' => 'audit-original-300x300.jpg', 'width' => 300, 'height' => 300],
            ],
        ]);

        $result = app(LegacyMediaAuditor::class)->audit();

        $this->assertSame(2, $result['checked']);
        $this->assertCount(1, $result['missing']);
        $this->assertSame('2099/01/audit-original-300x300.jpg', $result['missing'][0]['legacy_path']);

        @unlink($original);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function baseline(string $snapshot, array $overrides = [], string $path = '/'): SeoBaseline
    {
        return SeoBaseline::query()->create(array_merge([
            'snapshot' => $snapshot,
            'path' => $path,
            'http_status' => 200,
            'final_http_status' => 200,
            'final_url' => 'https://example.test'.$path,
            'redirect_count' => 0,
            'title' => 'Title',
            'meta_description' => 'Description',
            'h1' => 'Heading',
            'h1_count' => 1,
            'canonical' => 'https://kosargrup.com'.$path,
            'robots' => 'index, follow',
            'captured_at' => now(),
        ], $overrides));
    }

    private function html(): string
    {
        return <<<'HTML'
            <!doctype html>
            <html>
            <head>
                <title>Candidate page</title>
                <meta name="description" content="Description">
                <meta name="robots" content="index, follow">
                <meta property="og:title" content="Candidate page">
                <link rel="canonical" href="https://candidate.test/home/">
                <script type="application/ld+json">{"@graph":[{"@type":"Product"},{"@type":"BreadcrumbList","itemListElement":[]}]}</script>
            </head>
            <body>
                <h1>Candidate</h1>
                <a href="/other/">Other</a>
                <img src="/image.jpg" alt="Image">
            </body>
            </html>
            HTML;
    }
}
