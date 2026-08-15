<?php

declare(strict_types=1);

namespace App\Services\Marketplace;

use App\Enums\Marketplace;
use App\Models\MarketplaceAccount;
use App\Models\MarketplaceProduct;
use App\Models\Product;

class PriceCalculator
{
    public function salePrice(Product $product, MarketplaceAccount $account, ?MarketplaceProduct $map = null): float
    {
        $base = (float) ($product->catalogPrice() ?? $product->effectivePrice() ?? 0);

        return $this->apply($base, $account, $map, $product);
    }

    public function listPrice(Product $product, MarketplaceAccount $account, ?MarketplaceProduct $map = null): float
    {
        $compare = $product->catalogCompareAtPrice();
        $sale = $this->salePrice($product, $account, $map);

        if ($compare === null) {
            return $sale;
        }

        $listed = $this->apply((float) $compare, $account, $map, $product);

        return max($listed, $sale);
    }

    private function apply(float $price, MarketplaceAccount $account, ?MarketplaceProduct $map, Product $product): float
    {
        if ($price <= 0) {
            return 0.0;
        }

        $markup = $map?->price_markup !== null ? (float) $map->price_markup : (float) $account->price_markup;
        $type = $map?->price_markup_type ?: (string) $account->price_markup_type;

        if ($markup > 0) {
            $price = $type === 'fixed' ? $price + $markup : $price * (1 + $markup / 100);
        }

        if ($account->include_tax) {
            $vat = $account->marketplace->normalizeVatRate((int) ($account->vat_rate ?: $product->tax_rate ?: 20));
            $price *= 1 + ($vat / 100);
        }

        $price = round($price, 2);

        if ($this->shouldRoundToNine($account->marketplace)) {
            $price = $this->roundToNine($price);
        }

        return $price;
    }

    private function shouldRoundToNine(Marketplace $marketplace): bool
    {
        return (bool) config('kosar.marketplaces.round_to_nine.'.$marketplace->value, false);
    }

    private function roundToNine(float $price): float
    {
        $ceil = (int) ceil($price);
        $last = $ceil % 10;

        if ($last === 9) {
            return (float) $ceil;
        }

        return (float) ($ceil + (9 - $last));
    }
}
