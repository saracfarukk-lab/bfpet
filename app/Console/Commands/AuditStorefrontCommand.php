<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\ContentStatus;
use App\Enums\ProductStatus;
use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Redirect;
use App\Services\Seo\CanonicalUrl;
use App\Support\Safety\LiveWriteGuard;
use Illuminate\Console\Command;

class AuditStorefrontCommand extends Command
{
    protected $signature = 'kosar:audit-storefront {--json : JSON yazdir}';

    protected $description = 'URL, canonical, 301 ve medya adreslerinin canli kalipla uyumunu denetler';

    /** @var list<string> */
    private array $failures = [];

    public function handle(LiveWriteGuard $guard): int
    {
        $this->assertCanonicalHost();
        $this->assertTrailingSlash();
        $this->assertSafety($guard);
        $this->assertProductUrls();
        $this->assertCategoryUrls();
        $this->assertContentUrls();
        $this->assertLegacyRedirects();
        $this->assertMediaPaths();

        if ($this->option('json')) {
            $this->line((string) json_encode([
                'ok' => $this->failures === [],
                'failures' => $this->failures,
            ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        } else {
            foreach ($this->failures as $failure) {
                $this->error($failure);
            }

            if ($this->failures === []) {
                $this->info('URL/SEO denetimi geçti. Canonical host: '.CanonicalUrl::host());
            }
        }

        return $this->failures === [] ? self::SUCCESS : self::FAILURE;
    }

    private function assertCanonicalHost(): void
    {
        $host = CanonicalUrl::host();

        if (! str_starts_with($host, 'https://')) {
            $this->failures[] = "Canonical host https ile başlamıyor: {$host}";
        }

        if (str_contains($host, 'localhost') || str_contains($host, ':8000')) {
            $this->failures[] = 'Canonical APP_URL/localhost olamaz.';
        }
    }

    private function assertTrailingSlash(): void
    {
        if (! config('kosar.urls.trailing_slash')) {
            $this->failures[] = 'Sondaki / kapatılmış; WooCommerce URL’leri kırılır.';
        }
    }

    private function assertSafety(LiveWriteGuard $guard): void
    {
        foreach ($guard->status() as $flag => $enabled) {
            if ($enabled) {
                $this->failures[] = "Canlı yazma açık: {$flag}";
            }
        }
    }

    private function assertProductUrls(): void
    {
        $base = '/'.config('kosar.urls.product_base').'/';

        Product::query()->where('status', ProductStatus::Published)->each(function (Product $product) use ($base): void {
            $url = $product->url();

            if ($product->slug === '' || ! str_starts_with($url, $base) || ! str_ends_with($url, '/')) {
                $this->failures[] = "Ürün URL kalıbı bozulmuş: {$url}";
            }

            if ($url !== $base.$product->slug.'/') {
                $this->failures[] = "Ürün slug’ı URL’den sapmış: {$url}";
            }
        });
    }

    private function assertCategoryUrls(): void
    {
        $base = '/'.config('kosar.urls.category_base').'/';

        ProductCategory::query()->where('is_visible', true)->each(function (ProductCategory $category) use ($base): void {
            $url = $category->url();

            if (! str_starts_with($url, $base) || ! str_ends_with($url, '/')) {
                $this->failures[] = "Kategori URL kalıbı bozulmuş: {$url}";
            }
        });
    }

    private function assertContentUrls(): void
    {
        Page::query()->where('status', ContentStatus::Published)->each(function (Page $page): void {
            if (! str_ends_with($page->url(), '/')) {
                $this->failures[] = "Sayfa URL’sinde / yok: {$page->url()}";
            }
        });

        Post::query()->where('status', ContentStatus::Published)->each(function (Post $post): void {
            if (! str_ends_with($post->url(), '/')) {
                $this->failures[] = "Yazı URL’sinde / yok: {$post->url()}";
            }
        });
    }

    private function assertLegacyRedirects(): void
    {
        foreach ((array) config('kosar.seo.legacy_redirects', []) as $rule) {
            $exists = Redirect::query()
                ->where('source_path', $rule['source'])
                ->where('target_path', $rule['target'])
                ->where('is_active', true)
                ->exists();

            if (! $exists) {
                $this->failures[] = "Eksik 301: {$rule['source']} → {$rule['target']}";
            }
        }
    }

    private function assertMediaPaths(): void
    {
        $prefix = rtrim((string) config('kosar.legacy_media.url_prefix'), '/');

        Media::query()->whereNotNull('legacy_path')->each(function (Media $media) use ($prefix): void {
            $url = $media->url();

            if (! str_starts_with($url, $prefix.'/')) {
                $this->failures[] = "Medya adresi WP yolundan sapmış: {$url}";
            }

            if (str_contains($url, 'localhost') || str_starts_with($url, 'http://') || str_starts_with($url, 'https://')) {
                $this->failures[] = "Medya mutlak host içeriyor: {$url}";
            }
        });
    }
}
