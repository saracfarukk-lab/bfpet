<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Import\WordPress\WordPressImporter;
use Illuminate\Console\Command;

class ImportWordPressCommand extends Command
{
    protected $signature = 'kosar:import-wordpress
                            {--dry-run : Kaynak WP\'ye ve kalici kayitlara yazmaz; Laravel islemi geri alinir}
                            {--only= : catalog,content,commerce (virgul)}
                            {--connection= : Salt okunur WP baglantisi (varsayilan legacy_grup)}';

    protected $description = 'WordPress/WooCommerce verisini Laravel\'e aktarir (kaynak yalnizca okunur)';

    public function handle(WordPressImporter $importer): int
    {
        $only = array_values(array_filter(array_map('trim', explode(',', (string) $this->option('only')))));
        $dryRun = (bool) $this->option('dry-run');
        $connection = $this->option('connection') ?: null;

        $this->info($dryRun ? 'Dry-run: kalıcı yazma yok.' : 'Import başlıyor (yalnızca Laravel veritabanına yazılır).');

        $report = $importer->import(dryRun: $dryRun, only: $only, connection: $connection);

        $this->table(['Tür', 'Eklenen', 'Güncellenen', 'Atlanan'], $this->rows($report->created, $report->updated, $report->skipped));

        foreach ($report->warnings as $warning) {
            $this->warn($warning);
        }

        $this->info('Tamam.');

        return self::SUCCESS;
    }

    /**
     * @param  array<string, int>  $created
     * @param  array<string, int>  $updated
     * @param  array<string, int>  $skipped
     * @return list<list<string|int>>
     */
    private function rows(array $created, array $updated, array $skipped): array
    {
        $keys = array_unique([...array_keys($created), ...array_keys($updated), ...array_keys($skipped)]);
        sort($keys);

        $rows = [];

        foreach ($keys as $key) {
            $rows[] = [$key, $created[$key] ?? 0, $updated[$key] ?? 0, $skipped[$key] ?? 0];
        }

        return $rows;
    }
}
