<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Marketplace\MarketplaceOrderImporter;
use Illuminate\Console\Command;

class FetchMarketplaceOrdersCommand extends Command
{
    protected $signature = 'kosar:fetch-marketplace-orders';

    protected $description = 'Aktif pazaryerlerinden sipariş çeker ve tekilleştirerek içe aktarır';

    public function handle(MarketplaceOrderImporter $importer): int
    {
        $count = $importer->fetchActiveAccounts();

        $this->info("{$count} pazaryeri siparişi işlendi.");

        return self::SUCCESS;
    }
}
