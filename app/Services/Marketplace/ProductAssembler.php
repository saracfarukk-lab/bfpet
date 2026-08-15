<?php

declare(strict_types=1);

namespace App\Services\Marketplace;

use App\Enums\Marketplace;
use App\Models\MarketplaceBrandMap;
use App\Models\MarketplaceCategoryAttribute;
use App\Models\MarketplaceCategoryMap;
use App\Models\MarketplaceProduct;
use App\Models\Product;
use App\Services\Stock\StockService;

class ProductAssembler
{
    public function __construct(
        private readonly PriceCalculator $prices,
        private readonly StockService $stock,
    ) {}

    /**
     * @return list<string>
     */
    public function errors(Product $product, Marketplace $marketplace, ?MarketplaceProduct $map = null): array
    {
        if (! $marketplace->supportsProductApi()) {
            return ['Akakçe ürün API’si yok; XML feed kullanılır.'];
        }

        $errors = [];

        if (blank($product->sku)) {
            $errors[] = 'SKU gerekli.';
        }

        if (($product->catalogPrice() ?? 0) <= 0) {
            $errors[] = 'Satış fiyatı gerekli.';
        }

        if ($this->categoryMap($product, $marketplace) === null) {
            $errors[] = 'Kategori eşlemesi yok.';
        }

        if ($product->brand_id && $this->brandMap($product, $marketplace) === null) {
            $errors[] = 'Marka eşlemesi yok.';
        }

        foreach ($this->missingRequiredAttributes($product, $marketplace, $map) as $name) {
            $errors[] = "Zorunlu özellik eksik: {$name}";
        }

        return $errors;
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(Product $product, MarketplaceProduct $map): array
    {
        $account = $map->account;
        $marketplace = $map->marketplace;
        $category = $this->categoryMap($product, $marketplace);
        $brand = $this->brandMap($product, $marketplace);

        return [
            'marketplace' => $marketplace->value,
            'sku' => $product->sku,
            'barcode' => $product->sku,
            'title' => $product->name,
            'description' => strip_tags((string) $product->description),
            'stock' => $this->stockQty($product),
            'sale_price' => $account ? $this->prices->salePrice($product, $account, $map) : (float) $product->catalogPrice(),
            'list_price' => $account ? $this->prices->listPrice($product, $account, $map) : (float) $product->catalogPrice(),
            'vat_rate' => $account?->marketplace->normalizeVatRate((int) ($account->vat_rate ?? 20)),
            'category_id' => $category?->remote_id,
            'category_name' => $category?->remote_name,
            'brand_id' => $brand?->remote_id,
            'brand_name' => $brand?->remote_name,
            'attributes' => $this->attributes($product, $marketplace, $map),
        ];
    }

    public function stockQty(Product $product): int
    {
        $available = $this->stock->available($product);

        return $available ?? max(0, (int) $product->stock_quantity);
    }

    public function categoryMap(Product $product, Marketplace $marketplace): ?MarketplaceCategoryMap
    {
        $product->loadMissing('categories');

        $ids = $product->categories->pluck('id');

        if ($ids->isEmpty()) {
            return null;
        }

        return MarketplaceCategoryMap::query()
            ->where('marketplace', $marketplace)
            ->whereIn('product_category_id', $ids)
            ->first();
    }

    public function brandMap(Product $product, Marketplace $marketplace): ?MarketplaceBrandMap
    {
        if (! $product->brand_id) {
            return null;
        }

        return MarketplaceBrandMap::query()
            ->where('marketplace', $marketplace)
            ->where('brand_id', $product->brand_id)
            ->first();
    }

    /**
     * @return list<array{id: string, name: string, value_id: ?string, value: ?string}>
     */
    public function attributes(Product $product, Marketplace $marketplace, ?MarketplaceProduct $map): array
    {
        $category = $this->categoryMap($product, $marketplace);

        if ($category === null) {
            return [];
        }

        $overrides = $map?->attribute_overrides ?? [];
        $defs = MarketplaceCategoryAttribute::query()
            ->where('marketplace', $marketplace)
            ->where('remote_category_id', $category->remote_id)
            ->get();

        $rows = [];

        foreach ($defs as $def) {
            $override = $overrides[$def->attribute_remote_id] ?? null;
            $rows[] = [
                'id' => $def->attribute_remote_id,
                'name' => $def->attribute_name,
                'value_id' => is_array($override) ? ($override['value_id'] ?? $def->value_remote_id) : $def->value_remote_id,
                'value' => is_array($override) ? ($override['value'] ?? $def->value_text) : $def->value_text,
            ];
        }

        return $rows;
    }

    /**
     * @return list<string>
     */
    private function missingRequiredAttributes(Product $product, Marketplace $marketplace, ?MarketplaceProduct $map): array
    {
        $category = $this->categoryMap($product, $marketplace);

        if ($category === null) {
            return [];
        }

        $required = MarketplaceCategoryAttribute::query()
            ->required()
            ->where('marketplace', $marketplace)
            ->where('remote_category_id', $category->remote_id)
            ->get();

        if ($required->isEmpty()) {
            return [];
        }

        $built = collect($this->attributes($product, $marketplace, $map))->keyBy('id');
        $missing = [];

        foreach ($required as $def) {
            $row = $built->get($def->attribute_remote_id);
            $filled = filled($row['value_id'] ?? null) || filled($row['value'] ?? null);

            if (! $filled) {
                $missing[] = $def->attribute_name;
            }
        }

        return $missing;
    }
}
