<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Marketplace\MarketplaceSyncService;
use Illuminate\Console\Command;

class ResolveMarketplaceJobsCommand extends Command
{
    protected $signature = 'kosar:resolve-marketplace-jobs {--limit=50 : Bir calistirmada islenecek kayit sayisi}';

    protected $description = 'Asenkron pazaryeri batch/job sonuçlarını ve hata kuyruğunu çözer';

    public function handle(MarketplaceSyncService $sync): int
    {
        $count = $sync->resolvePending((int) $this->option('limit'));

        $this->info("{$count} pazaryeri işi çözümlendi.");

        return self::SUCCESS;
    }
}
