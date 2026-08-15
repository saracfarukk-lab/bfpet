<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Support\Safety\LiveWriteGuard;
use Tests\TestCase;

/**
 * PROJE-PLANI.md "Kesin izolasyon kurali" maddesinin regresyon testleri.
 */
class IsolationTest extends TestCase
{
    protected bool $seed = false;

    public function test_legacy_connections_are_marked_read_only(): void
    {
        foreach (config('kosar.isolation.read_only_connections') as $connection) {
            $this->assertTrue(
                config("database.connections.{$connection}.read_only"),
                "[{$connection}] baglantisi read_only olarak isaretlenmeli.",
            );
        }
    }

    public function test_application_database_differs_from_source_databases(): void
    {
        $application = config('database.connections.'.config('database.default').'.database');

        foreach (config('kosar.isolation.read_only_connections') as $connection) {
            $this->assertNotSame(
                config("database.connections.{$connection}.database"),
                $application,
                'Uygulama veritabanı kaynak veritabanıyla aynı olamaz.',
            );
        }
    }

    public function test_source_paths_are_outside_the_writable_root(): void
    {
        $base = rtrim(str_replace('\\', '/', base_path()), '/');
        $paths = config('kosar.isolation.read_only_paths');

        $this->assertNotEmpty($paths, 'Kaynak proje yolları tanımlı olmalı.');

        foreach ($paths as $path) {
            $normalized = rtrim(str_replace('\\', '/', $path), '/');

            $this->assertStringStartsNotWith(
                $base,
                $normalized,
                "Kaynak yol yazılabilir kökün içinde olmamalı: {$path}",
            );
        }
    }

    public function test_safety_defaults_ship_closed(): void
    {
        $defaults = require config_path('kosar.php');

        $this->assertFalse($defaults['safety']['allow_live_writes'] ?? true);

        foreach (LiveWriteGuard::channels() as $channel) {
            $this->assertFalse(
                $defaults['safety']['channels'][$channel] ?? true,
                "[{$channel}] kanalı .env dosyasında varsayılan olarak kapalı olmalı.",
            );
        }
    }

    public function test_gitignore_excludes_sql_dumps_and_legacy_media(): void
    {
        $gitignore = file_get_contents(base_path('.gitignore'));

        foreach (['*.sql', '/public/wp-content/uploads/', '.env'] as $pattern) {
            $this->assertStringContainsString(
                $pattern,
                $gitignore,
                "PII ve gizli anahtar sızmaması için .gitignore [{$pattern}] içermeli.",
            );
        }
    }
}
