<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Seo\RedirectWriter;
use Illuminate\Console\Command;

class SyncSeoRulesCommand extends Command
{
    protected $signature = 'kosar:sync-seo-rules';

    protected $description = 'MU-plugin D500/D750/hub 301 kurallarini yonlendirme tablosuna yazar';

    public function handle(RedirectWriter $writer): int
    {
        $count = $writer->syncLegacyRules();

        $this->info("{$count} SEO yönlendirme kuralı senkronlandı.");

        return self::SUCCESS;
    }
}
