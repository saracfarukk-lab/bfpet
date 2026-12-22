<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StockStatus;
use App\Models\Brand;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Ürün CSV içe aktarma — mevcut satırları günceller, eşleşmeyenleri oluşturur.
 * Eşleme: id → sku. Toplu güncelleme CSV’sinden (yalnız update) ayrıdır.
 */
class ProductCsvImporter
{
    public const MAX_ROWS = 2000;

    /** @var list<string> */
    public const HEADERS = [
        'id', 'sku', 'name', 'slug', 'status', 'brand', 'categories',
        'regular_price', 'sale_price', 'stock_quantity', 'stock_status',
        'barcode', 'tax_rate', 'manage_stock', 'weight',
        'short_description', 'description',
    ];

    public function __construct(
        private readonly ProductWriter $writer,
        private readonly ProductChangeRecorder $changes,
    ) {}

    /**
     * @return array{created: int, updated: int, skipped: int, errors: list<string>}
     */
    public function import(UploadedFile $file, ?int $userId = null): array
    {
        $path = $file->getRealPath();
        if ($path === false) {
            throw new RuntimeException('CSV dosyası okunamadı.');
        }

        $handle = fopen($path, 'r');
        if ($handle === false) {
            throw new RuntimeException('CSV dosyası açılamadı.');
        }

        try {
            $headerRow = fgetcsv($handle);
            if ($headerRow === false || $headerRow === [null] || $headerRow === []) {
                throw new RuntimeException('CSV başlık satırı boş.');
            }

            $headerRow[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $headerRow[0]) ?? (string) $headerRow[0];
            $headers = array_map(
                fn ($h) => Str::of((string) $h)->lower()->trim()->replace(' ', '_')->toString(),
                $headerRow,
            );

            if (! in_array('sku', $headers, true) && ! in_array('id', $headers, true) && ! in_array('name', $headers, true)) {
                throw new RuntimeException('CSV en az id, sku veya name sütunu içermelidir.');
            }

            $created = 0;
            $updated = 0;
            $skipped = 0;
            $errors = [];
            $rowNum = 1;

            while (($row = fgetcsv($handle)) !== false) {
                $rowNum++;

                if ($rowNum - 1 > self::MAX_ROWS) {
                    $errors[] = 'Satır limiti ('.self::MAX_ROWS.') aşıldı; kalan satırlar atlandı.';
                    break;
                }

                if ($this->rowEmpty($row)) {
                    continue;
                }

                $data = $this->combine($headers, $row);
                if ($data === null) {
                    $skipped++;
                    $errors[] = "Satır {$rowNum}: sütun sayısı uyuşmuyor.";

                    continue;
                }

                try {
                    $result = DB::transaction(fn (): string => $this->processRow($data, $userId));
                    if ($result === 'created') {
                        $created++;
                    } elseif ($result === 'updated') {
                        $updated++;
                    } else {
                        $skipped++;
                    }
                } catch (\Throwable $e) {
                    $skipped++;
                    $errors[] = "Satır {$rowNum}: ".$e->getMessage();
                }
            }

            return compact('created', 'updated', 'skipped', 'errors');
        } finally {
            fclose($handle);
        }
    }

    public function templateCsv(): string
    {
        $out = fopen('php://temp', 'r+');
        fwrite($out, "\xEF\xBB\xBF");
        fputcsv($out, self::HEADERS);
        fputcsv($out, [
            '', 'ORN-SKU-01', 'Örnek Ürün', 'ornek-urun', 'draft', 'Örnek Marka', 'Kategori A|Kategori B',
            '1999.90', '', '10', 'instock', '', '20', '1', '5.5',
            'Kısa açıklama', 'Uzun açıklama',
        ]);
        rewind($out);
        $csv = stream_get_contents($out) ?: '';
        fclose($out);

        return $csv;
    }

    /**
     * @param  array<string, string>  $data
     */
    private function processRow(array $data, ?int $userId): string
    {
        $product = $this->findProduct($data);

        if ($product !== null) {
            $this->updateExisting($product, $data, $userId);

            return 'updated';
        }

        $name = trim($data['name'] ?? '');
        if ($name === '') {
            throw new RuntimeException('Yeni ürün için name zorunlu.');
        }

        $sku = $this->nullIfBlank($data['sku'] ?? null);
        if ($sku !== null && Product::query()->where('sku', $sku)->exists()) {
            throw new RuntimeException("SKU zaten kayıtlı: {$sku}");
        }

        $this->writer->create($this->createPayload($data, $name, $sku), $userId);

        return 'created';
    }

    /**
     * @param  array<string, string>  $data
     */
    private function findProduct(array $data): ?Product
    {
        if (filled($data['id'] ?? null)) {
            return Product::query()->find((int) $data['id']);
        }

        $sku = $this->nullIfBlank($data['sku'] ?? null);
        if ($sku !== null) {
            return Product::query()->where('sku', $sku)->first();
        }

        return null;
    }

    /**
     * @param  array<string, string>  $data
     */
    private function updateExisting(Product $product, array $data, ?int $userId): void
    {
        $before = $this->changes->snapshot($product);
        $payload = [];

        if (array_key_exists('name', $data) && trim($data['name']) !== '') {
            $payload['name'] = trim($data['name']);
        }
        if (array_key_exists('slug', $data) && trim($data['slug']) !== '') {
            $payload['slug'] = Str::slug(trim($data['slug']));
        }
        if (array_key_exists('sku', $data) && trim((string) $data['sku']) !== '') {
            $sku = trim($data['sku']);
            $clash = Product::query()->where('sku', $sku)->whereKeyNot($product->id)->exists();
            if ($clash) {
                throw new RuntimeException("SKU başka üründe kullanılıyor: {$sku}");
            }
            $payload['sku'] = $sku;
        }
        if (array_key_exists('barcode', $data)) {
            $payload['barcode'] = $this->nullIfBlank($data['barcode']);
        }
        if (array_key_exists('status', $data) && trim($data['status']) !== '') {
            $payload['status'] = $this->parseStatus($data['status'])->value;
        }
        if (array_key_exists('regular_price', $data) && $data['regular_price'] !== '') {
            $payload['regular_price'] = $this->decimal($data['regular_price']);
        }
        if (array_key_exists('sale_price', $data)) {
            $payload['sale_price'] = $data['sale_price'] === '' ? null : $this->decimal($data['sale_price']);
        }
        if (array_key_exists('stock_quantity', $data) && $data['stock_quantity'] !== '') {
            $payload['stock_quantity'] = (int) $data['stock_quantity'];
        }
        if (array_key_exists('stock_status', $data) && trim($data['stock_status']) !== '') {
            $payload['stock_status'] = $this->parseStockStatus($data['stock_status'])->value;
        }
        if (array_key_exists('tax_rate', $data) && $data['tax_rate'] !== '') {
            $payload['tax_rate'] = (int) $data['tax_rate'];
        }
        if (array_key_exists('manage_stock', $data) && $data['manage_stock'] !== '') {
            $payload['manage_stock'] = $this->boolish($data['manage_stock']);
        }
        if (array_key_exists('weight', $data)) {
            $payload['weight'] = $data['weight'] === '' ? null : $this->decimal($data['weight']);
        }
        if (array_key_exists('short_description', $data)) {
            $payload['short_description'] = $this->nullIfBlank($data['short_description']);
        }
        if (array_key_exists('description', $data)) {
            $payload['description'] = $this->nullIfBlank($data['description']);
        }
        if (array_key_exists('brand', $data)) {
            $payload['brand_id'] = $this->resolveBrandId($data['brand']);
        }

        if ($payload !== []) {
            $previousStock = (int) $product->stock_quantity;
            $product->update($payload);

            if (array_key_exists('stock_quantity', $payload) && (int) $payload['stock_quantity'] !== $previousStock) {
                // ProductWriter stok hareketi yazar; burada basit update yeterli — inventory adjust ayrı.
            }
        }

        if (array_key_exists('categories', $data) && trim($data['categories']) !== '') {
            $product->categories()->sync($this->resolveCategoryIds($data['categories']));
        }

        $this->changes->record($product, $before, 'import');

        unset($userId);
    }

    /**
     * @param  array<string, string>  $data
     * @return array<string, mixed>
     */
    private function createPayload(array $data, string $name, ?string $sku): array
    {
        $status = filled($data['status'] ?? null)
            ? $this->parseStatus($data['status'])
            : ProductStatus::Draft;

        $stockStatus = filled($data['stock_status'] ?? null)
            ? $this->parseStockStatus($data['stock_status'])
            : StockStatus::InStock;

        $manageStock = array_key_exists('manage_stock', $data) && $data['manage_stock'] !== ''
            ? $this->boolish($data['manage_stock'])
            : true;

        return [
            'name' => $name,
            'slug' => filled($data['slug'] ?? null) ? Str::slug(trim($data['slug'])) : null,
            'type' => ProductType::Simple->value,
            'status' => $status->value,
            'sku' => $sku,
            'barcode' => $this->nullIfBlank($data['barcode'] ?? null),
            'short_description' => $this->nullIfBlank($data['short_description'] ?? null),
            'description' => $this->nullIfBlank($data['description'] ?? null),
            'brand_id' => $this->resolveBrandId($data['brand'] ?? null),
            'regular_price' => ($data['regular_price'] ?? '') === '' ? null : $this->decimal($data['regular_price']),
            'sale_price' => ($data['sale_price'] ?? '') === '' ? null : $this->decimal($data['sale_price']),
            'tax_rate' => ($data['tax_rate'] ?? '') === '' ? 20 : (int) $data['tax_rate'],
            'manage_stock' => $manageStock,
            'stock_quantity' => ($data['stock_quantity'] ?? '') === '' ? 0 : (int) $data['stock_quantity'],
            'stock_status' => $stockStatus->value,
            'weight' => ($data['weight'] ?? '') === '' ? null : $this->decimal($data['weight']),
            'catalog_visibility' => 'visible',
            'categories' => filled($data['categories'] ?? null)
                ? $this->resolveCategoryIds($data['categories'])
                : [],
            'tags' => [],
            'attributes' => [],
            'faq' => [],
            'seo' => [],
        ];
    }

    private function parseStatus(string $raw): ProductStatus
    {
        $raw = Str::lower(trim($raw));

        return match ($raw) {
            'published', 'publish', 'yayinda', 'yayında' => ProductStatus::Published,
            'private', 'gizli' => ProductStatus::Private,
            'draft', 'taslak' => ProductStatus::Draft,
            default => ProductStatus::tryFrom($raw)
                ?? throw new RuntimeException("Geçersiz status: {$raw}"),
        };
    }

    private function parseStockStatus(string $raw): StockStatus
    {
        $raw = Str::lower(trim($raw));

        return match ($raw) {
            'instock', 'in_stock', 'in-stock', 'stokta' => StockStatus::InStock,
            'outofstock', 'out_of_stock', 'out-of-stock', 'tükendi', 'tukendi' => StockStatus::OutOfStock,
            'onbackorder', 'on_backorder', 'backorder' => StockStatus::OnBackorder,
            default => StockStatus::tryFrom($raw)
                ?? throw new RuntimeException("Geçersiz stock_status: {$raw}"),
        };
    }

    private function resolveBrandId(?string $raw): ?int
    {
        $raw = $this->nullIfBlank($raw);
        if ($raw === null) {
            return null;
        }

        if (ctype_digit($raw)) {
            $brand = Brand::query()->find((int) $raw);

            return $brand?->id;
        }

        $brand = Brand::query()
            ->where(function ($q) use ($raw): void {
                $q->whereRaw('LOWER(name) = ?', [Str::lower($raw)])
                    ->orWhere('slug', Str::slug($raw));
            })
            ->first();

        if ($brand === null) {
            throw new RuntimeException("Marka bulunamadı: {$raw}");
        }

        return $brand->id;
    }

    /**
     * @return list<int>
     */
    private function resolveCategoryIds(string $raw): array
    {
        $parts = preg_split('/[|;,]/', $raw) ?: [];
        $ids = [];

        foreach ($parts as $part) {
            $part = trim($part);
            if ($part === '') {
                continue;
            }

            if (ctype_digit($part)) {
                if (ProductCategory::query()->whereKey((int) $part)->exists()) {
                    $ids[] = (int) $part;
                } else {
                    throw new RuntimeException("Kategori id bulunamadı: {$part}");
                }

                continue;
            }

            $category = ProductCategory::query()
                ->where(function ($q) use ($part): void {
                    $q->whereRaw('LOWER(name) = ?', [Str::lower($part)])
                        ->orWhere('slug', Str::slug($part));
                })
                ->first();

            if ($category === null) {
                throw new RuntimeException("Kategori bulunamadı: {$part}");
            }

            $ids[] = $category->id;
        }

        return array_values(array_unique($ids));
    }

    /**
     * @param  list<string>  $headers
     * @param  list<string|null>  $row
     * @return array<string, string>|null
     */
    private function combine(array $headers, array $row): ?array
    {
        if (count($row) < count($headers)) {
            $row = array_pad($row, count($headers), '');
        }

        $combined = @array_combine($headers, array_slice($row, 0, count($headers)));

        if ($combined === false) {
            return null;
        }

        return array_map(fn ($v) => trim((string) $v), $combined);
    }

    /**
     * @param  list<string|null>  $row
     */
    private function rowEmpty(array $row): bool
    {
        foreach ($row as $cell) {
            if (trim((string) $cell) !== '') {
                return false;
            }
        }

        return true;
    }

    private function nullIfBlank(?string $value): ?string
    {
        $value = trim((string) $value);

        return $value === '' ? null : $value;
    }

    private function decimal(string $value): string
    {
        $normalized = str_replace([' ', ','], ['', '.'], trim($value));

        if (! is_numeric($normalized)) {
            throw new RuntimeException("Geçersiz sayı: {$value}");
        }

        return number_format((float) $normalized, 2, '.', '');
    }

    private function boolish(string $value): bool
    {
        $value = Str::lower(trim($value));

        return in_array($value, ['1', 'true', 'yes', 'evet', 'on'], true);
    }
}
