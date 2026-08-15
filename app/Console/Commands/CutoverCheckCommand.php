<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Customer;
use App\Models\Media;
use App\Models\Order;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\Redirect;
use App\Services\Import\WordPress\LegacyMediaSyncer;
use Illuminate\Console\Command;

class CutoverCheckCommand extends Command
{
    protected $signature = 'kosar:cutover-check';

    protected $description = 'Gecis oncesi izolasyon, URL/SEO ve import envanterini dogrular';

    public function handle(LegacyMediaSyncer $media): int
    {
        $this->info('Geçiş öncesi denetim. Canlı hosting’e yazılmaz.');

        $doctor = $this->call('kosar:doctor');
        $audit = $this->call('kosar:audit-storefront');
        $seo = $this->call('kosar:seo-compare');

        $onDisk = $media->filesOnDisk();
        $inDb = Media::query()->whereNotNull('legacy_path')->count();

        $this->newLine();
        $this->table(['Kalem', 'Adet'], [
            ['Ürün', Product::query()->count()],
            ['Sayfa', Page::query()->count()],
            ['Yazı', Post::query()->count()],
            ['Müşteri', Customer::query()->count()],
            ['Sipariş', Order::query()->count()],
            ['301', Redirect::query()->where('is_active', true)->count()],
            ['Medya kaydı', $inDb],
            ['Medya dosyası (disk)', $onDisk],
        ]);

        if ($inDb > 0 && $onDisk === 0) {
            $this->warn('Görseller henüz diskte yok. php artisan kosar:sync-legacy-media --from-live');
        }

        $this->warn('Canlı WordPress yedeği bu komutla alınmaz; hosting paneli onayı gerekir.');
        $this->line('Delta: php artisan kosar:import-wordpress (idempotent, WP’ye yazmaz).');
        $this->line('Yerel Laravel yedeği: php artisan kosar:backup-database');

        return $doctor === self::SUCCESS && $audit === self::SUCCESS && $seo === self::SUCCESS
            ? self::SUCCESS
            : self::FAILURE;
    }
}
