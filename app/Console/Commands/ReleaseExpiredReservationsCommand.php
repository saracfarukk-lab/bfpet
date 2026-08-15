<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Stock\StockService;
use Illuminate\Console\Command;

class ReleaseExpiredReservationsCommand extends Command
{
    protected $signature = 'kosar:release-expired-reservations';

    protected $description = 'Süresi dolmuş stok rezervasyonlarını serbest bırakır';

    public function handle(StockService $stock): int
    {
        $count = $stock->releaseExpired();

        $this->info("{$count} stok rezervasyonu serbest bırakıldı.");

        return self::SUCCESS;
    }
}
