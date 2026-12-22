<?php

declare(strict_types=1);

namespace App\Services\Pricing;

use App\Enums\ProductType;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\CustomerGroupPrice;
use App\Models\Product;
use App\Models\ProductVariation;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * Bayiye (müşteri grubuna) özel fiyat hesaplama.
 *
 * Kurallar (giriş yapmış müşteri için):
 *  1. Ürün/varyasyon için gruba tanımlı özel fiyat varsa o aday olur.
 *  2. Yoksa grubun iskonto oranı liste fiyatından (regular_price) düşülür.
 *  3. Geçerli kampanya fiyatı (effectivePrice) da adaydır.
 *  4. Müşteri birden çok gruptaysa tüm grupların adayları değerlendirilir.
 *  Sonuç: adaylardan en düşüğü. Giriş yapmamış ziyaretçi normal fiyatı görür.
 */
class DealerPricing
{
    /** @var array<int, Collection<int, CustomerGroup>> */
    private array $groupCache = [];

    /** @var array<string, Collection<int, CustomerGroupPrice>> */
    private array $priceCache = [];

    public function __construct(private readonly Request $request) {}

    public function currentCustomer(): ?Customer
    {
        $user = $this->request->user('customer');

        return $user instanceof Customer ? $user : null;
    }

    /**
     * Sepete eklenecek birim fiyat. Varyasyon fiyatı yoksa ürün fiyatına düşer.
     */
    public function unitPrice(Product $product, ?ProductVariation $variation = null, ?Customer $customer = null): ?float
    {
        $customer ??= $this->currentCustomer();

        $base = $variation?->effectivePrice();
        $regular = $variation?->regular_price;

        if ($base === null || $base === '') {
            $base = $product->effectivePrice();
            $regular = $product->regular_price;
        }

        if ($base === null || $base === '') {
            return null;
        }

        $best = (float) $base;
        $groups = $this->groupsFor($customer);

        if ($groups->isEmpty()) {
            return $best;
        }

        $special = $this->pricesFor($groups, $product->id);

        foreach ($groups as $group) {
            $candidate = $this->specialPrice($special, $group->id, $variation?->id);

            if ($candidate === null && (float) $group->discount_rate > 0 && $regular !== null && (float) $regular > 0) {
                $rate = min(100.0, (float) $group->discount_rate);
                $candidate = round((float) $regular * (1 - $rate / 100), 2);
            }

            if ($candidate !== null && $candidate < $best) {
                $best = $candidate;
            }
        }

        return max(0.0, $best);
    }

    /**
     * Kart ve ürün sayfasında gösterilecek fiyat (varyasyonlularda en düşüğü).
     */
    public function catalogPrice(Product $product, ?Customer $customer = null): ?float
    {
        $customer ??= $this->currentCustomer();

        if ($this->groupsFor($customer)->isEmpty()) {
            return $product->catalogPrice();
        }

        if (($product->type ?? ProductType::Simple)->hasVariations()) {
            $product->loadMissing('variations');

            $prices = $product->variations
                ->filter(fn (ProductVariation $variation): bool => $variation->is_active && $variation->effectivePrice() !== null)
                ->map(fn (ProductVariation $variation): ?float => $this->unitPrice($product, $variation, $customer))
                ->filter(fn (?float $price): bool => $price !== null);

            if ($prices->isNotEmpty()) {
                return $prices->min();
            }
        }

        return $this->unitPrice($product, null, $customer);
    }

    /**
     * Üstü çizili gösterilecek liste fiyatı; indirim yoksa null.
     */
    public function catalogCompareAtPrice(Product $product, ?Customer $customer = null): ?float
    {
        $customer ??= $this->currentCustomer();

        if ($this->groupsFor($customer)->isEmpty()) {
            return $product->catalogCompareAtPrice();
        }

        $price = $this->catalogPrice($product, $customer);

        if ($price === null) {
            return null;
        }

        $regular = $product->regular_price !== null ? (float) $product->regular_price : null;

        if (($product->type ?? ProductType::Simple)->hasVariations()) {
            $cheapest = $product->variations
                ->filter(fn (ProductVariation $variation): bool => $variation->is_active && $variation->effectivePrice() !== null)
                ->sortBy(fn (ProductVariation $variation): float => (float) $this->unitPrice($product, $variation, $customer))
                ->first();

            if ($cheapest !== null) {
                $regular = $cheapest->regular_price !== null ? (float) $cheapest->regular_price : null;
            }
        }

        return $regular !== null && $regular > $price ? $regular : null;
    }

    /**
     * Çok ürünlü listelerde ürün başına sorgu atmamak için müşterinin grup
     * fiyatlarını tek sorguda önbelleğe alır.
     *
     * @param  list<int>  $productIds
     */
    public function warm(?Customer $customer, array $productIds): void
    {
        $groups = $this->groupsFor($customer);

        if ($groups->isEmpty() || $productIds === []) {
            return;
        }

        $ids = $groups->pluck('id')->sort()->values()->all();
        $rows = CustomerGroupPrice::query()
            ->whereIn('customer_group_id', $ids)
            ->get()
            ->groupBy('product_id');

        foreach ($productIds as $productId) {
            $this->priceCache[implode(',', $ids).'|'.$productId] = $rows->get($productId, collect());
        }
    }

    /**
     * @return Collection<int, CustomerGroup>
     */
    public function groupsFor(?Customer $customer): Collection
    {
        if ($customer === null) {
            return collect();
        }

        return $this->groupCache[$customer->id] ??= $customer->groups()
            ->where('is_active', true)
            ->get();
    }

    public function flush(): void
    {
        $this->groupCache = [];
        $this->priceCache = [];
    }

    /**
     * @param  Collection<int, CustomerGroup>  $groups
     * @return Collection<int, CustomerGroupPrice>
     */
    private function pricesFor(Collection $groups, int $productId): Collection
    {
        $ids = $groups->pluck('id')->sort()->values()->all();
        $key = implode(',', $ids).'|'.$productId;

        return $this->priceCache[$key] ??= CustomerGroupPrice::query()
            ->whereIn('customer_group_id', $ids)
            ->where('product_id', $productId)
            ->get();
    }

    /**
     * Önce varyasyona özel fiyat, yoksa ürün geneli özel fiyat.
     *
     * @param  Collection<int, CustomerGroupPrice>  $rows
     */
    private function specialPrice(Collection $rows, int $groupId, ?int $variationId): ?float
    {
        $forGroup = $rows->where('customer_group_id', $groupId);

        $row = ($variationId !== null ? $forGroup->firstWhere('variation_key', $variationId) : null)
            ?? $forGroup->firstWhere('variation_key', 0);

        return $row !== null ? (float) $row->price : null;
    }
}
