<?php

declare(strict_types=1);

namespace Tests\Feature\Console;

use App\Models\SeoBaseline;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CutoverCheckCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_cutover_check_passes_while_live_writes_stay_closed(): void
    {
        $this->baseline(SeoBaseline::SNAPSHOT_LIVE);
        $this->baseline(SeoBaseline::SNAPSHOT_LARAVEL);

        $this->artisan('kosar:cutover-check')
            ->assertSuccessful()
            ->expectsOutputToContain('SEO cutover gate')
            ->expectsOutputToContain('KOSAR_FORCE_NOINDEX');
    }

    public function test_cutover_check_blocks_when_seo_snapshots_are_missing(): void
    {
        $this->artisan('kosar:cutover-check')->assertFailed();
    }

    public function test_sqlite_backup_is_skipped_for_in_memory_tests(): void
    {
        $this->artisan('kosar:backup-database')
            ->assertSuccessful()
            ->expectsOutputToContain('Bellek içi SQLite');
    }

    private function baseline(string $snapshot): void
    {
        SeoBaseline::query()->create([
            'snapshot' => $snapshot,
            'path' => '/',
            'http_status' => 200,
            'final_http_status' => 200,
            'final_url' => 'https://kosargrup.com/',
            'redirect_count' => 0,
            'title' => 'Koşar Grup',
            'h1' => 'Koşar Grup',
            'h1_count' => 1,
            'canonical' => 'https://kosargrup.com/',
            'robots' => 'index, follow',
            'captured_at' => now(),
        ]);
    }
}
