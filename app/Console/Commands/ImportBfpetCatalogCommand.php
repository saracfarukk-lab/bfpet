<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StockStatus;
use App\Models\Brand;
use App\Models\Media;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductVariation;
use App\Services\Media\MediaLibrary;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

/**
 * bfpet.com.tr kataloğunu (ad, stok kodu, barkod, fiyat, renk/beden, resim)
 * database/data/bfpet-katalog.json dosyasından içeri alır. Tekrar çalıştırmak
 * güvenlidir: ürünler slug, çeşitler stok kodu ile eşleşip güncellenir.
 */
class ImportBfpetCatalogCommand extends Command
{
    protected $signature = 'bfpet:katalog-aktar
        {--resimsiz : Eksik resimleri siteden indirme}
        {--demo-gizle : Lokal demo ürünlerini (LPX-/MNX- kodlu) taslağa al}';

    protected $description = 'bfpet.com.tr ürün kataloğunu resimleriyle içeri alır';

    private const FOLDER = 'katalog';

    private const THUMB = 480;

    private int $missingImages = 0;

    /** @var array<string, int> */
    private array $mediaIds = [];

    public function handle(): int
    {
        $path = database_path('data/bfpet-katalog.json');
        $catalog = json_decode((string) file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);
        $source = (string) $catalog['source'];

        $this->info('Resimler hazırlanıyor...');
        $this->withProgressBar($catalog['products'], function (array $row) use ($source): void {
            foreach (array_unique(array_filter([$row['image'], ...array_column($row['variations'], 'image')])) as $image) {
                $this->prepareImage($source, $image, $row['name']);
            }
        });
        $this->newLine();

        $this->info('Ürünler kaydediliyor...');
        DB::transaction(function () use ($catalog): void {
            foreach ($catalog['products'] as $position => $row) {
                $this->importProduct($row, $position);
            }
        });

        if ($this->option('demo-gizle')) {
            $hidden = Product::query()
                ->where('status', ProductStatus::Published)
                ->where(fn ($q) => $q->where('sku', 'like', 'LPX-%')->orWhere('sku', 'like', 'MNX-%'))
                ->update(['status' => ProductStatus::Draft]);
            $this->line("Taslağa alınan demo ürün: {$hidden}");
        }

        $this->info(count($catalog['products']).' ürün aktarıldı.');

        if ($this->missingImages > 0) {
            $this->warn("{$this->missingImages} resim alınamadı; komutu tekrar çalıştırınca yalnızca eksikler denenir.");
        }

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $row
     */
    private function importProduct(array $row, int $position): void
    {
        $brand = filled($row['brand'])
            ? Brand::query()->firstOrCreate(['slug' => Str::slug($row['brand'])], ['name' => $row['brand'], 'position' => 0])
            : null;

        $hasVariations = $row['variations'] !== [];
        $product = Product::query()->withTrashed()->firstOrNew(['slug' => $row['slug']]);

        $product->fill([
            'type' => $hasVariations ? ProductType::Variable : ProductType::Simple,
            'name' => $row['name'],
            'sku' => $hasVariations ? null : $this->freeSku($row['sku'], $product),
            'barcode' => $hasVariations ? null : $row['barcode'],
            'brand_id' => $brand?->id,
            ...$this->prices((float) $row['price'], $row['compare'] ?? null),
            // Sitede stok adedi yayınlanmıyor; yalnızca var/yok bilgisi alınır.
            'manage_stock' => false,
            'stock_status' => $row['in_stock'] ? StockStatus::InStock : StockStatus::OutOfStock,
        ]);

        if (! $product->exists) {
            $product->fill([
                'status' => ProductStatus::Published,
                'short_description' => $row['name'],
                'position' => $position,
                'published_at' => now(),
            ]);
        }

        $product->save();
        $product->categories()->syncWithoutDetaching($this->categoryIds($row['categories']));

        if (isset($this->mediaIds[$row['image']])) {
            $product->media()->wherePivot('role', Product::MEDIA_FEATURED)->detach();
            $product->attachMedia(Media::query()->findOrFail($this->mediaIds[$row['image']]), Product::MEDIA_FEATURED);
        }

        foreach ($row['variations'] as $index => $data) {
            $this->importVariation($product, $data, $index);
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function importVariation(Product $product, array $data, int $index): void
    {
        $variation = $data['sku'] !== null
            ? ProductVariation::query()->firstOrNew(['sku' => $data['sku']])
            : $product->variations()->whereNull('sku')->get()
                ->first(fn (ProductVariation $v): bool => $v->attribute_values === $data['options'])
                ?? new ProductVariation;

        $variation->fill([
            'product_id' => $product->id,
            'barcode' => $data['barcode'],
            'attribute_values' => $data['options'],
            ...$this->prices((float) $data['price'], $data['compare']),
            'manage_stock' => false,
            'stock_status' => $data['in_stock'] ? StockStatus::InStock : StockStatus::OutOfStock,
            'image_media_id' => $this->mediaIds[$data['image']] ?? $variation->image_media_id,
            'position' => $index,
        ])->save();
    }

    /**
     * @return array{regular_price: float, sale_price: ?float}
     */
    private function prices(float $price, float|int|null $compare): array
    {
        return $compare !== null && $compare > $price
            ? ['regular_price' => (float) $compare, 'sale_price' => $price]
            : ['regular_price' => $price, 'sale_price' => null];
    }

    /**
     * @param  list<array{name: string, slug: string}>  $path
     * @return list<int>
     */
    private function categoryIds(array $path): array
    {
        $ids = [];
        $parent = null;

        foreach ($path as $node) {
            $category = ProductCategory::query()->firstOrCreate(
                ['parent_id' => $parent, 'slug' => $node['slug']],
                ['name' => $node['name'], 'is_visible' => true],
            );
            $ids[] = $parent = $category->id;
        }

        return $ids;
    }

    private function freeSku(?string $sku, Product $product): ?string
    {
        if (blank($sku)) {
            return null;
        }

        $taken = Product::query()->withTrashed()->where('sku', $sku)
            ->when($product->exists, fn ($q) => $q->whereKeyNot($product->id))
            ->exists();

        return $taken ? null : $sku;
    }

    private function prepareImage(string $source, string $image, string $name): void
    {
        if (isset($this->mediaIds[$image])) {
            return;
        }

        $disk = Storage::disk(MediaLibrary::DISK);
        $relative = Str::after($image, '/media/');
        $file = pathinfo(str_replace('/', '_', $relative), PATHINFO_FILENAME).'-'.substr(md5($image), 0, 6);
        $path = self::FOLDER.'/'.$file.'.webp';

        if (! $disk->exists($path)) {
            $original = self::FOLDER.'/'.$file.'.'.Str::lower(pathinfo($relative, PATHINFO_EXTENSION));

            if ($disk->exists($original)) {
                $path = $original;
            } elseif ($this->option('resimsiz') || ! ($path = $this->download($source.$image, $path, $original))) {
                $this->missingImages++;

                return;
            }
        }

        $size = @getimagesize($disk->path($path)) ?: [null, null];

        $this->mediaIds[$image] = Media::query()->updateOrCreate(
            ['disk' => MediaLibrary::DISK, 'path' => $path],
            [
                'filename' => basename($path),
                'mime_type' => $size['mime'] ?? 'image/webp',
                'size' => $disk->size($path),
                'width' => $size[0],
                'height' => $size[1],
                'alt' => $name,
                'title' => $name,
            ],
        )->id;
    }

    /**
     * Resmi indirir ve telefonda hızlı açılması için küçültür. PHP'de GD kapalıysa
     * orijinal dosya saklanır.
     */
    private function download(string $url, string $thumbPath, string $originalPath): ?string
    {
        $disk = Storage::disk(MediaLibrary::DISK);

        try {
            $response = Http::timeout(40)->retry(2, 500)->get($url);
        } catch (Throwable) {
            return null;
        }

        $body = $response->body();

        if (! $response->successful() || @getimagesizefromstring($body) === false) {
            return null;
        }

        $thumb = $this->thumbnail($body);
        $target = $thumb !== null ? $thumbPath : $originalPath;
        $disk->put($target, $thumb ?? $body);

        return $target;
    }

    private function thumbnail(string $body): ?string
    {
        if (! function_exists('imagewebp')) {
            return null;
        }

        $image = @imagecreatefromstring($body);

        if ($image === false) {
            return null;
        }

        [$w, $h] = [imagesx($image), imagesy($image)];
        $scale = min(1, self::THUMB / max($w, $h));
        [$tw, $th] = [max(1, (int) round($w * $scale)), max(1, (int) round($h * $scale))];

        $thumb = imagecreatetruecolor($tw, $th);
        imagefill($thumb, 0, 0, (int) imagecolorallocate($thumb, 255, 255, 255));
        imagecopyresampled($thumb, $image, 0, 0, 0, 0, $tw, $th, $w, $h);

        ob_start();
        imagewebp($thumb, null, 78);

        return (string) ob_get_clean();
    }
}
