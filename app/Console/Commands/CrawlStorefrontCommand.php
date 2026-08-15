<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Services\Seo\StorefrontCrawler;
use Illuminate\Console\Command;

class CrawlStorefrontCommand extends Command
{
    protected $signature = 'kosar:crawl-storefront';

    protected $description = 'Yayinli URL\'lerde 200, tek H1 ve kosargrup.com canonical denetler';

    public function handle(StorefrontCrawler $crawler): int
    {
        $rows = $crawler->crawl();
        $failed = 0;
        $table = [];

        foreach ($rows as $row) {
            if ($row['issues'] !== []) {
                $failed++;
            }

            $table[] = [
                $row['path'],
                $row['status'],
                $row['h1'],
                $row['canonical_ok'] ? 'evet' : 'hayır',
                implode('; ', $row['issues']),
            ];
        }

        $this->table(['URL', 'HTTP', 'H1', 'Canonical', 'Sorun'], $table);
        $this->info(($failed === 0 ? 'Tümü geçti' : "{$failed} sayfa sorunlu").' / '.count($rows).' URL.');

        return $failed === 0 ? self::SUCCESS : self::FAILURE;
    }
}
