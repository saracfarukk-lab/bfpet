<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Marketplace\MarketplaceSyncService;
use Illuminate\Console\Command;

class SyncMarketplacePriceStockCommand extends Command
{
    protected $signature = 'kosar:sync-marketplace-price-stock';

    protected $description = 'Aktif pazaryeri hesaplarına fiyat ve stok gönderir (canlı kapalıysa dry-run)';

    public function handle(MarketplaceSyncService $sync): int
    {
        $count = $sync->syncAllPriceStock();

        $this->info("{$count} pazaryeri fiyat/stok kaydı işlendi.");

        return self::SUCCESS;
    }
}
