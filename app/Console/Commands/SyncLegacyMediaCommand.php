<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Import\WordPress\LegacyMediaSyncer;
use Illuminate\Console\Command;

class SyncLegacyMediaCommand extends Command
{
    protected $signature = 'kosar:sync-legacy-media
                            {--from-live : Eksik dosyalari canli siteden GET ile indir (WP\'ye yazmaz)}
                            {--dry-run : Dosya yazmadan say}';

    protected $description = 'WP medyasini public/wp-content/uploads altina ayni goreli yolla kopyalar';

    public function handle(LegacyMediaSyncer $syncer): int
    {
        $fromLive = (bool) $this->option('from-live');
        $dryRun = (bool) $this->option('dry-run');

        $this->info($dryRun ? 'Dry-run: dosya yazılmayacak.' : 'Medya senkronu başlıyor (yalnızca Laravel public/).');

        if ($syncer->sourceRoot() !== null) {
            $this->line('Yerel kaynak: '.$syncer->sourceRoot());
        } elseif (! $fromLive) {
            $this->warn('Yerel uploads yok. Canlı dosyalar için --from-live kullanın.');
        }

        $report = $syncer->sync(fromLive: $fromLive, dryRun: $dryRun);

        $this->table(
            ['Kopyalanan', 'İndirilen', 'Zaten var', 'Eksik'],
            [[$report['copied'], $report['downloaded'], $report['skipped'], $report['missing']]],
        );

        if ($report['missing'] > 0 && ! $fromLive) {
            $this->warn('Eksik dosyalar var. php artisan kosar:sync-legacy-media --from-live');
        }

        return self::SUCCESS;
    }
}
