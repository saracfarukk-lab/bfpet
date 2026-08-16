<?php

declare(strict_types=1);

namespace App\Services\Catalog;

use App\Enums\ProductStatus;
use App\Enums\StockStatus;
use App\Models\ActivityLog;
use App\Models\Product;
use App\Support\Audit\ActivityLogger;

/**
 * Ürün alan değişimlerini ActivityLog'a yapılandırılmış olarak yazar.
 */
class ProductChangeRecorder
{
    /** @var array<string, string> */
    public const FIELDS = [
        'name' => 'Ad',
        'sku' => 'SKU',
        'status' => 'Durum',
        'brand_id' => 'Marka',
        'regular_price' => 'Normal fiyat',
        'sale_price' => 'İndirimli fiyat',
        'cost_price' => 'Maliyet',
        'stock_quantity' => 'Stok',
        'stock_status' => 'Stok durumu',
        'manage_stock' => 'Stok takibi',
        'tax_rate' => 'KDV',
        'weight' => 'Ağırlık',
        'catalog_visibility' => 'Katalog görünürlüğü',
        'is_featured' => 'Öne çıkan',
    ];

    public function __construct(private readonly ActivityLogger $logger) {}

    /**
     * @return array<string, mixed>
     */
    public function snapshot(Product $product): array
    {
        return [
            'name' => $product->name,
            'sku' => $product->sku,
            'status' => $product->status instanceof ProductStatus
                ? $product->status->value
                : $product->status,
            'brand_id' => $product->brand_id,
            'regular_price' => $product->regular_price !== null ? (string) $product->regular_price : null,
            'sale_price' => $product->sale_price !== null ? (string) $product->sale_price : null,
            'cost_price' => $product->cost_price !== null ? (string) $product->cost_price : null,
            'stock_quantity' => (int) $product->stock_quantity,
            'stock_status' => $product->stock_status instanceof StockStatus
                ? $product->stock_status->value
                : $product->stock_status,
            'manage_stock' => (bool) $product->manage_stock,
            'tax_rate' => (int) $product->tax_rate,
            'weight' => $product->weight !== null ? (string) $product->weight : null,
            'catalog_visibility' => $product->catalog_visibility,
            'is_featured' => (bool) $product->is_featured,
        ];
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $extra
     */
    public function record(
        Product $product,
        array $before,
        string $source = 'form',
        ?string $description = null,
        array $extra = [],
    ): ?ActivityLog {
        $after = $this->snapshot($product->fresh() ?? $product);
        $changes = $this->diff($before, $after);

        if ($changes === []) {
            return null;
        }

        $summary = collect($changes)
            ->map(fn (array $c): string => $c['label'])
            ->take(4)
            ->implode(', ');

        return $this->logger->log(
            'product.changed',
            $description ?? "Ürün değişti: {$product->name} ({$summary})",
            $product,
            array_merge([
                'source' => $source,
                'changes' => $changes,
            ], $extra),
        );
    }

    /**
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     * @return array<string, array{label: string, from: string, to: string}>
     */
    public function diff(array $before, array $after): array
    {
        $changes = [];

        foreach (self::FIELDS as $field => $label) {
            $from = $before[$field] ?? null;
            $to = $after[$field] ?? null;

            if ($this->same($from, $to)) {
                continue;
            }

            $changes[$field] = [
                'label' => $label,
                'from' => $this->format($field, $from),
                'to' => $this->format($field, $to),
            ];
        }

        return $changes;
    }

    private function same(mixed $a, mixed $b): bool
    {
        if (is_bool($a) || is_bool($b)) {
            return (bool) $a === (bool) $b;
        }

        if (is_numeric($a) && is_numeric($b)) {
            return (float) $a === (float) $b;
        }

        return (string) ($a ?? '') === (string) ($b ?? '');
    }

    private function format(string $field, mixed $value): string
    {
        if ($value === null || $value === '') {
            return '—';
        }

        return match ($field) {
            'status' => ProductStatus::tryFrom((string) $value)?->label() ?? (string) $value,
            'stock_status' => StockStatus::tryFrom((string) $value)?->label() ?? (string) $value,
            'manage_stock', 'is_featured' => ((bool) $value) ? 'Evet' : 'Hayır',
            'brand_id' => '#'.(string) $value,
            default => (string) $value,
        };
    }
}
