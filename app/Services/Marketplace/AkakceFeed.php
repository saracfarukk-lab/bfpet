<?php

declare(strict_types=1);

namespace App\Services\Marketplace;

use App\Enums\Marketplace;
use App\Enums\ProductStatus;
use App\Models\MarketplaceAccount;
use App\Models\MarketplaceProduct;
use App\Models\Product;
use App\Services\Seo\CanonicalUrl;

class AkakceFeed
{
    public function __construct(private readonly PriceCalculator $prices) {}

    public function token(): string
    {
        $account = MarketplaceAccount::query()->where('marketplace', Marketplace::Akakce)->first();
        $fromAccount = $account?->credential('feed_token');

        if (is_string($fromAccount) && $fromAccount !== '') {
            return $fromAccount;
        }

        return (string) config('kosar.marketplaces.akakce_feed_token');
    }

    public function tokenIsValid(?string $given): bool
    {
        $expected = $this->token();

        return $expected !== '' && is_string($given) && hash_equals($expected, $given);
    }

    public function xml(): string
    {
        $account = MarketplaceAccount::query()->where('marketplace', Marketplace::Akakce)->first();
        $limit = (int) config('kosar.marketplaces.akakce_feed_limit', 3000);

        $productIds = MarketplaceProduct::query()
            ->where('marketplace', Marketplace::Akakce)
            ->pluck('product_id');

        $products = Product::query()
            ->where('status', ProductStatus::Published)
            ->when(
                $productIds->isNotEmpty(),
                fn ($query) => $query->whereIn('id', $productIds),
                fn ($query) => $query->whereRaw('0 = 1'),
            )
            ->with(['marketplaceStates' => fn ($q) => $q->where('marketplace', Marketplace::Akakce)])
            ->limit($limit)
            ->get();

        $xml = new \XMLWriter;
        $xml->openMemory();
        $xml->startDocument('1.0', 'UTF-8');
        $xml->startElement('akakce-feed');
        $xml->writeAttribute('version', '1');
        $xml->writeAttribute('generated', now()->toIso8601String());
        $xml->writeAttribute('store', CanonicalUrl::home());

        foreach ($products as $product) {
            $map = $product->marketplaceStates->first();
            $price = $account
                ? $this->prices->salePrice($product, $account, $map)
                : (float) $product->catalogPrice();

            $xml->startElement('product');
            $xml->writeElement('sku', (string) $product->sku);
            $xml->writeElement('name', $product->name);
            $xml->writeElement('url', CanonicalUrl::absolute($product->url()));
            $xml->writeElement('price', number_format($price, 2, '.', ''));
            $xml->writeElement('stock', (string) max(0, (int) $product->stock_quantity));
            $xml->endElement();
        }

        $xml->endElement();

        return $xml->outputMemory();
    }
}
