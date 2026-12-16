<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Enums\ProductType;
use App\Enums\StockStatus;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductReview;
use App\Models\ProductVariation;
use App\Support\Dealer\DealerAccess;
use App\Support\Storefront\Branding;

class SchemaBuilder
{
    /**
     * @return list<array<string, mixed>>
     */
    public function organizationAndWebsite(): array
    {
        $orgId = CanonicalUrl::host().'/#organization';
        $siteId = CanonicalUrl::host().'/#website';
        $logoUrl = $this->absoluteMedia(Branding::logoUrl());
        $sameAs = array_values(array_filter((array) config('kosar.site.same_as', [])));

        $organization = array_filter([
            '@type' => 'Organization',
            '@id' => $orgId,
            'name' => config('kosar.site.organization_name'),
            'url' => CanonicalUrl::home(),
            'telephone' => config('kosar.site.organization_phone') ?: null,
            'email' => config('kosar.site.organization_email') ?: null,
            'logo' => $logoUrl ? [
                '@type' => 'ImageObject',
                '@id' => CanonicalUrl::host().'/#logo',
                'url' => $logoUrl,
                'contentUrl' => $logoUrl,
                'caption' => config('kosar.site.organization_name'),
            ] : null,
            'address' => $this->postalAddress(),
            'sameAs' => $sameAs !== [] ? $sameAs : null,
            'hasMerchantReturnPolicy' => $this->merchantReturnPolicy(),
        ]);

        $website = [
            '@type' => 'WebSite',
            '@id' => $siteId,
            'url' => CanonicalUrl::home(),
            'name' => config('kosar.site.organization_name'),
            'publisher' => ['@id' => $orgId],
            'potentialAction' => [
                '@type' => 'SearchAction',
                'target' => CanonicalUrl::absolute('/ara/').'?q={search_term_string}',
                'query-input' => 'required name=search_term_string',
            ],
        ];

        return [$organization, $website];
    }

    /**
     * @param  list<array{name: string, url: string}>  $crumbs
     * @return array<string, mixed>
     */
    public function breadcrumb(array $crumbs): array
    {
        $items = [];

        foreach (array_values($crumbs) as $index => $crumb) {
            $items[] = [
                '@type' => 'ListItem',
                'position' => $index + 1,
                'name' => $crumb['name'],
                'item' => CanonicalUrl::absolute($crumb['url']),
            ];
        }

        return [
            '@type' => 'BreadcrumbList',
            'itemListElement' => $items,
        ];
    }

    /**
     * @param  list<array{question: string, answer: string}>  $faq
     * @return array<string, mixed>|null
     */
    public function faqPage(array $faq): ?array
    {
        if ($faq === []) {
            return null;
        }

        return [
            '@type' => 'FAQPage',
            'mainEntity' => array_map(fn (array $item): array => [
                '@type' => 'Question',
                'name' => strip_tags($item['question']),
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => strip_tags($item['answer']),
                ],
            ], $faq),
        ];
    }

    /**
     * @param  list<array{question: string, answer: string}>  $faq
     * @param  list<array{name: string, url: string}>  $crumbs
     * @return list<array<string, mixed>>
     */
    public function product(Product $product, array $faq, array $crumbs): array
    {
        $graph = $this->organizationAndWebsite();
        $graph[] = $this->breadcrumb($crumbs);

        $barcode = trim((string) $product->barcode);
        $images = $this->productImages($product);
        $reviews = $this->reviewNodes($product);

        $schema = array_filter([
            '@type' => 'Product',
            '@id' => CanonicalUrl::absolute($product->url()).'#product',
            'name' => $product->name,
            'sku' => $product->sku,
            'mpn' => $product->sku ?: null,
            'gtin' => $barcode !== '' ? $barcode : null,
            'url' => CanonicalUrl::absolute($product->url()),
            'description' => $product->short_description ?: strip_tags((string) $product->description),
            'image' => $images === [] ? null : (count($images) === 1 ? $images[0] : $images),
            'brand' => $product->brand ? [
                '@type' => 'Brand',
                'name' => $product->brand->name,
            ] : null,
            'offers' => $this->productOffer($product),
            'aggregateRating' => $this->aggregateRating($product),
            'review' => $reviews === [] ? null : $reviews,
        ]);

        $gtinKey = $this->gtinKey($barcode);

        if ($gtinKey !== null) {
            $schema[$gtinKey] = $barcode;
        }

        $graph[] = $schema;

        $faqSchema = $this->faqPage($faq);

        if ($faqSchema !== null) {
            $graph[] = $faqSchema;
        }

        return $graph;
    }

    /**
     * Fiyat yoksa Offer hiç yayınlanmaz (Google Product rich result kuralı).
     * Varyasyonlarda fiyat aralığı → AggregateOffer.
     *
     * @return array<string, mixed>|null
     */
    private function productOffer(Product $product): ?array
    {
        // Bayi modunda fiyat yalnizca onayli bayiye gosterilir; yapisal veriye de girmez.
        if (! DealerAccess::canSeePrices()) {
            return null;
        }

        $availability = match ($product->stock_status) {
            StockStatus::OutOfStock => 'https://schema.org/OutOfStock',
            StockStatus::OnBackorder => 'https://schema.org/BackOrder',
            default => 'https://schema.org/InStock',
        };

        $priceValidDays = max(1, (int) config('kosar.seo.offer_price_valid_days', 365));
        $priceValidUntil = now()->addDays($priceValidDays)->toDateString();
        $shared = [
            'url' => CanonicalUrl::absolute($product->url()),
            'priceCurrency' => config('kosar.site.currency'),
            'priceValidUntil' => $priceValidUntil,
            'availability' => $availability,
            'itemCondition' => 'https://schema.org/NewCondition',
            'seller' => ['@id' => CanonicalUrl::host().'/#organization'],
            'shippingDetails' => $this->shippingDetails(),
            'hasMerchantReturnPolicy' => config('kosar.seo.merchant_return.enabled')
                ? ['@id' => CanonicalUrl::host().'/#merchant-return-policy']
                : null,
        ];

        if (($product->type ?? ProductType::Simple)->hasVariations()) {
            $product->loadMissing('variations');

            $prices = $product->variations
                ->filter(fn (ProductVariation $variation): bool => $variation->is_active)
                ->map(fn (ProductVariation $variation): ?string => $variation->effectivePrice())
                ->filter()
                ->map(fn (string $price): float => (float) $price);

            if ($prices->isEmpty()) {
                return null;
            }

            $low = (float) $prices->min();
            $high = (float) $prices->max();

            if ($prices->count() > 1 && $low !== $high) {
                return array_filter([
                    '@type' => 'AggregateOffer',
                    'lowPrice' => $low,
                    'highPrice' => $high,
                    'offerCount' => $prices->count(),
                    ...$shared,
                ], fn (mixed $value): bool => $value !== null);
            }

            return array_filter([
                '@type' => 'Offer',
                'price' => $low,
                ...$shared,
            ], fn (mixed $value): bool => $value !== null);
        }

        $price = $product->catalogPrice();

        if ($price === null) {
            return null;
        }

        return array_filter([
            '@type' => 'Offer',
            'price' => $price,
            ...$shared,
        ], fn (mixed $value): bool => $value !== null);
    }

    /**
     * @return list<string>
     */
    private function productImages(Product $product): array
    {
        $urls = [];

        $featured = $this->absoluteMedia($product->featuredImage()?->url());
        if ($featured !== null) {
            $urls[] = $featured;
        }

        foreach ($product->gallery() as $media) {
            $url = $this->absoluteMedia($media->url());
            if ($url !== null && ! in_array($url, $urls, true)) {
                $urls[] = $url;
            }
        }

        return array_values($urls);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function aggregateRating(Product $product): ?array
    {
        $count = (int) $product->review_count;
        $rating = (float) $product->average_rating;

        if ($count < 1 || $rating <= 0) {
            return null;
        }

        return [
            '@type' => 'AggregateRating',
            'ratingValue' => round($rating, 2),
            'reviewCount' => $count,
            'bestRating' => 5,
            'worstRating' => 1,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function reviewNodes(Product $product): array
    {
        $reviews = $product->relationLoaded('reviews')
            ? $product->reviews
            : $product->reviews()->where('approved', true)->latest('id')->limit(10)->get();

        $nodes = [];

        foreach ($reviews as $review) {
            if (! $review instanceof ProductReview) {
                continue;
            }

            if (! $review->approved || (int) $review->rating < 1) {
                continue;
            }

            $body = trim((string) ($review->body ?: $review->title));

            $nodes[] = array_filter([
                '@type' => 'Review',
                'author' => [
                    '@type' => 'Person',
                    'name' => filled($review->author_name) ? $review->author_name : 'Müşteri',
                ],
                'datePublished' => $review->created_at?->toDateString(),
                'reviewBody' => $body !== '' ? $body : null,
                'name' => filled($review->title) ? $review->title : null,
                'reviewRating' => [
                    '@type' => 'Rating',
                    'ratingValue' => (int) $review->rating,
                    'bestRating' => 5,
                    'worstRating' => 1,
                ],
            ]);
        }

        return $nodes;
    }

    /**
     * @param  list<array{name: string, url: string}>  $crumbs
     * @param  iterable<int, Product>  $products  Current page products (visible list only).
     * @return list<array<string, mixed>>
     */
    public function collection(ProductCategory $category, array $crumbs, iterable $products = []): array
    {
        $graph = $this->organizationAndWebsite();
        $graph[] = $this->breadcrumb($crumbs);
        $graph[] = [
            '@type' => 'CollectionPage',
            'name' => $category->displayHeading(),
            'url' => CanonicalUrl::absolute($category->url()),
            'description' => $category->seo()->description ?: $category->description,
        ];

        $elements = [];
        $position = 0;

        foreach ($products as $product) {
            if (! $product instanceof Product) {
                continue;
            }

            $position++;
            $elements[] = [
                '@type' => 'ListItem',
                'position' => $position,
                'url' => CanonicalUrl::absolute($product->url()),
                'name' => $product->name,
            ];
        }

        if ($elements !== []) {
            $graph[] = [
                '@type' => 'ItemList',
                'name' => $category->displayHeading(),
                'numberOfItems' => count($elements),
                'itemListElement' => $elements,
            ];
        }

        return $graph;
    }

    /**
     * @param  list<array{name: string, url: string}>  $crumbs
     * @return list<array<string, mixed>>
     */
    public function article(Post $post, array $crumbs): array
    {
        $graph = $this->organizationAndWebsite();
        $graph[] = $this->breadcrumb($crumbs);
        $graph[] = array_filter([
            '@type' => 'Article',
            '@id' => CanonicalUrl::absolute($post->url()).'#article',
            'headline' => $post->title,
            'url' => CanonicalUrl::absolute($post->url()),
            'mainEntityOfPage' => [
                '@type' => 'WebPage',
                '@id' => CanonicalUrl::absolute($post->url()),
            ],
            'datePublished' => $post->published_at?->toAtomString(),
            'dateModified' => $post->updated_at?->toAtomString(),
            'author' => [
                '@type' => $post->displayAuthor() === config('kosar.site.organization_name')
                    ? 'Organization'
                    : 'Person',
                'name' => $post->displayAuthor(),
            ],
            'publisher' => ['@id' => CanonicalUrl::host().'/#organization'],
            'isPartOf' => ['@id' => CanonicalUrl::host().'/#website'],
            'description' => $post->excerpt,
            'image' => $this->absoluteMedia($post->featuredMedia?->url()),
        ]);

        return $graph;
    }

    /**
     * @param  list<array{name: string, url: string}>  $crumbs
     * @param  list<array{question: string, answer: string}>  $faq
     * @return list<array<string, mixed>>
     */
    public function webPage(Page $page, array $crumbs, array $faq = []): array
    {
        $graph = $this->organizationAndWebsite();
        $graph[] = $this->breadcrumb($crumbs);
        $graph[] = array_filter([
            '@type' => 'WebPage',
            'name' => $page->title,
            'url' => CanonicalUrl::absolute($page->url()),
            'description' => $page->excerpt,
        ]);

        $faqSchema = $this->faqPage($faq);

        if ($faqSchema !== null) {
            $graph[] = $faqSchema;
        }

        return $graph;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function postalAddress(): ?array
    {
        $street = trim((string) config('kosar.site.organization_address'));

        if ($street === '') {
            return null;
        }

        return [
            '@type' => 'PostalAddress',
            'streetAddress' => $street,
            'addressLocality' => 'İstanbul',
            'addressCountry' => 'TR',
        ];
    }

    private function gtinKey(string $barcode): ?string
    {
        return match (strlen($barcode)) {
            8 => ctype_digit($barcode) ? 'gtin8' : null,
            12 => ctype_digit($barcode) ? 'gtin12' : null,
            13 => ctype_digit($barcode) ? 'gtin13' : null,
            14 => ctype_digit($barcode) ? 'gtin14' : null,
            default => null,
        };
    }

    /**
     * @return array<string, mixed>|null
     */
    private function shippingDetails(): ?array
    {
        if (! config('kosar.shipping.free_shipping_enabled')) {
            return null;
        }

        $min = (float) config('kosar.shipping.free_shipping_min_total');

        return [
            '@type' => 'OfferShippingDetails',
            'shippingRate' => [
                '@type' => 'MonetaryAmount',
                'value' => 0,
                'currency' => config('kosar.site.currency'),
            ],
            'shippingDestination' => [
                '@type' => 'DefinedRegion',
                'addressCountry' => config('kosar.shipping.free_shipping_country', 'TR'),
            ],
            'deliveryTime' => [
                '@type' => 'ShippingDeliveryTime',
                'handlingTime' => [
                    '@type' => 'QuantitativeValue',
                    'minValue' => (int) config('kosar.shipping.handling_days.min', 0),
                    'maxValue' => (int) config('kosar.shipping.handling_days.max', 1),
                    'unitCode' => 'DAY',
                ],
                'transitTime' => [
                    '@type' => 'QuantitativeValue',
                    'minValue' => (int) config('kosar.shipping.transit_days.min', 1),
                    'maxValue' => (int) config('kosar.shipping.transit_days.max', 3),
                    'unitCode' => 'DAY',
                ],
            ],
            'description' => $min > 0
                ? number_format($min, 0, ',', '.').' TL ve üzeri ücretsiz kargo'
                : (string) config('kosar.shipping.free_shipping_label'),
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function merchantReturnPolicy(): ?array
    {
        if (! config('kosar.seo.merchant_return.enabled')) {
            return null;
        }

        return [
            '@type' => 'MerchantReturnPolicy',
            '@id' => CanonicalUrl::host().'/#merchant-return-policy',
            'applicableCountry' => (string) config('kosar.seo.merchant_return.country', 'TR'),
            'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
            'merchantReturnDays' => (int) config('kosar.seo.merchant_return.days', 14),
            'returnMethod' => 'https://schema.org/'.config('kosar.seo.merchant_return.method', 'ReturnByMail'),
            'returnFees' => 'https://schema.org/'.config('kosar.seo.merchant_return.fees', 'ReturnFeesCustomerResponsibility'),
            'merchantReturnLink' => CanonicalUrl::absolute('/iptal-ve-iade/'),
        ];
    }

    private function absoluteMedia(?string $url): ?string
    {
        if ($url === null || $url === '') {
            return null;
        }

        return str_starts_with($url, 'http') ? $url : CanonicalUrl::host().$url;
    }
}
