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
        $seoEnv = $this->reportSeoCutoverGate();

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
        $this->line('GSC (manuel): eski WP sitemap kaldır → https://kosargrup.com/sitemap_index.xml gönder.');

        return $doctor === self::SUCCESS
            && $audit === self::SUCCESS
            && $seo === self::SUCCESS
            && $seoEnv === self::SUCCESS
            ? self::SUCCESS
            : self::FAILURE;
    }

    /**
     * Canlı DNS/docroot flip etmez; FORCE_NOINDEX / CANONICAL_HOST tutarlılığını raporlar.
     */
    private function reportSeoCutoverGate(): int
    {
        $forceNoindex = (bool) config('kosar.seo.force_noindex');
        $canonical = rtrim((string) config('kosar.site.canonical_host'), '/');
        $appUrl = rtrim((string) config('app.url'), '/');
        $verification = filled(config('kosar.seo.google_site_verification'));
        $ok = true;

        $this->newLine();
        $this->info('SEO cutover gate (env — canlı .env bu komutla değiştirilmez)');
        $this->table(['Bayrak', 'Değer'], [
            ['APP_ENV', app()->environment()],
            ['APP_URL', $appUrl],
            ['KOSAR_CANONICAL_HOST', $canonical],
            ['KOSAR_FORCE_NOINDEX', $forceNoindex ? 'true' : 'false'],
            ['GOOGLE_SITE_VERIFICATION', $verification ? 'set' : 'empty'],
        ]);

        if (app()->environment(['local', 'staging']) && ! $forceNoindex) {
            $this->warn('Staging/local önerisi: KOSAR_FORCE_NOINDEX=true (Google staging’i indekslemesin).');
        }

        if (app()->environment('production') && $forceNoindex) {
            $this->warn('Production + FORCE_NOINDEX=true: DNS cutover smoke sonrası false yapın.');
        }

        if ($canonical !== 'https://kosargrup.com') {
            $this->warn("CANONICAL_HOST beklenen canlı değer değil: {$canonical}");
        }

        if (! app()->environment(['local', 'testing']) && ! $forceNoindex) {
            $appHost = parse_url($appUrl, PHP_URL_HOST);
            $canonicalHost = parse_url($canonical, PHP_URL_HOST);

            if (
                is_string($appHost) && $appHost !== ''
                && is_string($canonicalHost) && $canonicalHost !== ''
                && strcasecmp($appHost, $canonicalHost) !== 0
            ) {
                $this->error('APP_URL host ≠ CANONICAL_HOST ve FORCE_NOINDEX=false — duplicate index riski.');
                $ok = false;
            }
        }

        $this->line('Canlı cutover sırası: staging noindex → canlı CANONICAL_HOST + FORCE_NOINDEX=false → robots Allow/Sitemap → GSC sitemap swap.');

        return $ok ? self::SUCCESS : self::FAILURE;
    }
}
