<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\CommonPanel\CommonPanelDispatcher;
use Illuminate\Console\Command;

class DispatchCommonPanelCommand extends Command
{
    protected $signature = 'kosar:dispatch-common-panel {--limit=50 : Bir calistirmada islenecek kayit sayisi}';

    protected $description = 'Kuyruktaki Ortak Panel sipariş gönderimlerini dener';

    public function handle(CommonPanelDispatcher $dispatcher): int
    {
        $count = $dispatcher->processDue((int) $this->option('limit'));

        $this->info("{$count} Ortak Panel gönderimi işlendi.");

        return self::SUCCESS;
    }
}
