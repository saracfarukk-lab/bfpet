<?php

declare(strict_types=1);

namespace App\Services\Field;

use App\Enums\StockStatus;
use App\Models\Customer;
use App\Models\Media;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Services\Pricing\DealerPricing;
use App\Support\Storefront\ProductQuery;

/**
 * Müşteriye özel resimli ürün listesi. Liste tek seferde gönderilir; arama,
 * kategori ve adet girişi telefonda, yeni istek atmadan çalışır.
 */
class FieldCatalog
{
    public function __construct(private readonly DealerPricing $pricing) {}

    /**
     * @return array{products: list<array<string, mixed>>, categories: list<array{id: int, name: string}>}
     */
    public function for(Customer $customer): array
    {
        $products = ProductQuery::visible()
            ->with('variations.image')
            ->orderBy('name')
            ->get();

        $this->pricing->warm($customer, $products->modelKeys());

        $previous = OrderItem::query()
            ->whereIn('order_id', Order::query()->where('customer_id', $customer->id)->select('id'))
            ->whereNotNull('product_id')
            ->distinct()
            ->pluck('product_id')
            ->flip();

        $rows = [];
        $categories = [];

        foreach ($products as $product) {
            /** @var Product $product */
            $options = $this->options($product, $customer);

            if ($options === []) {
                continue;
            }

            foreach ($product->categories as $category) {
                $categories[$category->id] ??= [
                    'id' => $category->id,
                    'name' => $category->name,
                    'depth' => (int) $category->depth,
                    'count' => 0,
                ];
                $categories[$category->id]['count']++;
            }

            $rows[] = [
                'id' => $product->id,
                'name' => $product->name,
                'brand' => $product->brand?->name,
                'image' => $this->imageUrl($product->featuredImage()) ?? $options[0]['image'],
                'categories' => $product->categories->modelKeys(),
                'previous' => $previous->has($product->id),
                'options' => $options,
            ];
        }

        // Ana kategoriler önce, sonra ürün sayısı çok olanlar.
        usort($categories, fn (array $a, array $b): int => [$a['depth'], -$a['count']] <=> [$b['depth'], -$b['count']]);

        return [
            'products' => $rows,
            'categories' => array_map(
                fn (array $c): array => ['id' => $c['id'], 'name' => $c['name']],
                $categories,
            ),
        ];
    }

    /**
     * @return list<array{key: string, sku: ?string, barcode: ?string, label: ?string, price: float, image: ?string, in_stock: bool}>
     */
    private function options(Product $product, Customer $customer): array
    {
        if (! $product->type->hasVariations()) {
            $price = $this->pricing->unitPrice($product, null, $customer);

            return $price === null || $price <= 0 ? [] : [[
                'key' => self::key($product->id),
                'sku' => $product->sku,
                'barcode' => $product->barcode,
                'label' => null,
                'price' => $price,
                'image' => $this->imageUrl($product->featuredImage()),
                'in_stock' => $this->inStock($product, null),
            ]];
        }

        $options = [];

        foreach ($product->variations->where('is_active', true) as $variation) {
            /** @var ProductVariation $variation */
            $price = $this->pricing->unitPrice($product, $variation, $customer);

            if ($price === null || $price <= 0) {
                continue;
            }

            $options[] = [
                'key' => self::key($product->id, $variation->id),
                'sku' => $variation->sku,
                'barcode' => $variation->barcode,
                'label' => $variation->label(),
                'price' => $price,
                'image' => $this->imageUrl($variation->image) ?? $this->imageUrl($product->featuredImage()),
                'in_stock' => $this->inStock($product, $variation),
            ];
        }

        return $options;
    }

    public static function key(int $productId, ?int $variationId = null): string
    {
        return $productId.'-'.($variationId ?? 0);
    }

    private function inStock(Product $product, ?ProductVariation $variation): bool
    {
        $status = $variation?->stock_status ?? $product->stock_status;

        return $product->allow_backorders || $status !== StockStatus::OutOfStock;
    }

    private function imageUrl(?Media $media): ?string
    {
        return $media?->displayUrl(['woocommerce_thumbnail', 'woocommerce_single']);
    }
}
