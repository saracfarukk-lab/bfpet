@php
    /** @var \App\Models\Product $product */
    $image = $product->featuredImage();
    $pricesVisible = \App\Support\Dealer\DealerAccess::canSeePrices();
    $pricing = app(\App\Services\Pricing\DealerPricing::class);
    $isDealer = $pricesVisible && $pricing->groupsFor($pricing->currentCustomer())->isNotEmpty();
    $price = $pricesVisible ? $pricing->catalogPrice($product) : null;
    $compare = $pricesVisible ? $pricing->catalogCompareAtPrice($product) : null;
    $discount = ! $pricesVisible ? null : ($isDealer
        ? ($compare && $price !== null && $compare > 0 ? (int) round((1 - $price / $compare) * 100) : null)
        : $product->discountPercentage());
    $installments = $pricesVisible ? $product->catalogInstallmentCount() : null;
    $cardSizes = ['fynode-woo-product', 'woocommerce_single', 'medium', 'woocommerce_thumbnail'];
@endphp
<article class="product-card group flex h-full flex-col">
    <a href="{{ $product->url() }}" class="product-card-media relative block overflow-hidden rounded-theme-sm bg-gray-50 lg:rounded-theme-base">
        <span class="product-card-frame relative block aspect-square">
            @if ($image)
                <img
                    src="{{ $image->displayUrl($cardSizes) }}"
                    @if ($image->srcset()) srcset="{{ $image->srcset() }}" sizes="(min-width: 1400px) 18vw, (min-width: 1024px) 22vw, 45vw" @endif
                    alt="{{ $image->alt ?: $product->name }}"
                    width="{{ $image->displayWidth($cardSizes) ?? 450 }}"
                    height="{{ $image->displayHeight($cardSizes) ?? 450 }}"
                    loading="lazy"
                    decoding="async"
                    class="product-card-image h-full w-full object-contain transition duration-300 group-hover:scale-[1.03]"
                >
            @else
                <span class="flex h-full w-full items-center justify-center text-sm text-gray-400">Görsel yok</span>
            @endif
        </span>
        <span class="absolute top-3 left-3 flex flex-col gap-1">
            @if ($discount)
                <span class="inline-flex min-w-10 items-center justify-center rounded-full bg-sale px-2 py-1 text-3xs font-semibold text-white">%{{ $discount }}</span>
            @endif
        </span>
        @if ($product->hasFreeShipping())
            <span class="absolute bottom-3 left-3 rounded-full bg-white/95 px-2.5 py-1 text-3xs font-semibold text-gray-900 shadow-sm">
                {{ config('kosar.shipping.free_shipping_label') }}
            </span>
        @endif
    </a>
    <div class="product-card-body flex flex-1 flex-col pt-3 lg:px-2 lg:pt-4">
        @if ($product->relationLoaded('categories') && $product->categories->isNotEmpty())
            <p class="text-2xs text-gray-500">{{ $product->categories->pluck('name')->take(2)->implode(' ') }}</p>
        @endif
        <h3 class="mt-1 text-sm font-medium leading-snug text-gray-900">
            <a href="{{ $product->url() }}" class="hover:underline">{{ $product->name }}</a>
        </h3>
        <div class="mt-auto pt-3">
            @if (! $pricesVisible)
                <p class="text-sm text-gray-500">Fiyat için bayi girişi yapın</p>
            @elseif ($price !== null)
                <p class="flex flex-wrap items-baseline gap-2">
                    @if ($compare)
                        <span class="text-sm text-gray-400 line-through">{{ \App\Support\Storefront\Money::format($compare) }}</span>
                    @endif
                    <span class="text-base font-semibold text-gray-950">{{ \App\Support\Storefront\Money::format($price) }}</span>
                </p>
            @else
                <p class="text-sm text-gray-500">Fiyat için seçenekleri görün</p>
            @endif
            @if ($installments)
                <p class="mt-1 text-2xs text-gray-500">
                    Peşin fiyatına {{ $installments }} × {{ \App\Support\Storefront\Money::format($price / $installments) }}
                </p>
            @endif
            @if ($pricesVisible && $product->isPurchasable() && ! $product->type->hasVariations())
                <form method="post" action="{{ route('cart.add') }}" class="mt-3">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <button type="submit" class="sf-btn-primary h-10 w-full text-xs">Sepete Ekle</button>
                </form>
            @else
                <a href="{{ $product->url() }}" class="sf-btn-secondary mt-3 h-10 w-full text-xs">Detayları Gör</a>
            @endif
        </div>
    </div>
</article>
