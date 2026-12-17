@extends('site.layouts.app')

@php
    $featured = $product->featuredImage();
    $gallery = $product->gallery();
    $images = collect([$featured])->filter()->concat($gallery)->unique('id')->values();
    $pricesVisible = \App\Support\Dealer\DealerAccess::canSeePrices();
    $pricing = app(\App\Services\Pricing\DealerPricing::class);
    $isDealer = $pricesVisible && $pricing->groupsFor($pricing->currentCustomer())->isNotEmpty();
    $price = $pricesVisible ? $pricing->catalogPrice($product) : null;
    $compare = $pricesVisible ? $pricing->catalogCompareAtPrice($product) : null;
    $installments = $pricesVisible ? $product->catalogInstallmentCount() : null;
    $primary = $images->first();
    $home = config('kosar.storefront.home');
    $breadcrumbItems = $breadcrumbItems ?? [];
    $installmentBanks = $installmentBanks ?? [];
    $stageSizes = ['woocommerce_single', 'fynode-woo-product', 'medium_large', 'large'];
    $thumbSizes = ['woocommerce_gallery_thumbnail', 'thumbnail', 'medium'];
@endphp

@push('head')
    @if ($primary)
        <link
            rel="preload"
            as="image"
            href="{{ $primary->displayUrl($stageSizes) }}"
            @if ($primary->srcset())
                imagesrcset="{{ $primary->srcset() }}"
                imagesizes="(min-width: 1024px) 600px, 100vw"
            @endif
            fetchpriority="high"
        >
    @endif
@endpush

@section('content')
    <div class="sf-wrap py-6 lg:py-8">
        @include('site.partials.breadcrumb', ['items' => $breadcrumbItems])

        <div class="product-summary mt-6 grid gap-8 lg:grid-cols-2 lg:gap-10">
            <div class="product-gallery lg:sticky lg:top-[120px] lg:self-start" data-product-gallery>
                <button
                    type="button"
                    data-gallery-open
                    class="product-gallery-stage group relative mx-auto block aspect-square w-full max-w-[600px] overflow-hidden rounded-theme-base bg-gray-50 lg:mx-0"
                    aria-label="Görseli büyüt"
                >
                    @if ($pricesVisible && $product->discountPercentage())
                        <span class="product-gallery-sale" aria-hidden="true">%{{ $product->discountPercentage() }}</span>
                    @endif
                    @if ($primary)
                        <img
                            data-gallery-stage-image
                            src="{{ $primary->displayUrl($stageSizes) }}"
                            @if ($primary->srcset()) srcset="{{ $primary->srcset() }}" sizes="(min-width: 1024px) 600px, 100vw" @endif
                            alt="{{ $primary->alt ?: $product->name }}"
                            width="{{ $primary->displayWidth($stageSizes) ?? 600 }}"
                            height="{{ $primary->displayHeight($stageSizes) ?? 600 }}"
                            fetchpriority="high"
                            decoding="async"
                            class="h-full w-full object-contain p-5 transition duration-300 group-hover:scale-[1.02] lg:p-6"
                        >
                        <span class="product-gallery-zoom absolute right-3 bottom-3 inline-flex h-10 w-10 items-center justify-center rounded-full bg-white/90 text-gray-900 shadow-sm">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="m21 21-4.3-4.3M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14Z"/></svg>
                        </span>
                    @else
                        <span class="flex h-full items-center justify-center text-gray-400">Görsel yok</span>
                    @endif
                </button>

                @if ($images->count() > 1)
                    <div class="product-gallery-thumbs mt-3">
                        @foreach ($images as $index => $media)
                            <button
                                type="button"
                                data-gallery-thumb
                                data-gallery-index="{{ $index }}"
                                data-gallery-src="{{ $media->displayUrl($stageSizes) }}"
                                data-gallery-srcset="{{ $media->srcset() }}"
                                data-gallery-sizes="(min-width: 1024px) 600px, 100vw"
                                data-gallery-alt="{{ $media->alt ?: $product->name }}"
                                @class([
                                    'product-gallery-thumb overflow-hidden rounded-theme-sm border bg-gray-50',
                                    'border-gray-900 ring-2 ring-gray-900' => $loop->first,
                                    'border-gray-100' => ! $loop->first,
                                ])
                            >
                                <img
                                    src="{{ $media->displayUrl($thumbSizes) }}"
                                    alt=""
                                    width="66"
                                    height="66"
                                    loading="lazy"
                                    decoding="async"
                                    class="aspect-square w-full object-contain p-1"
                                >
                            </button>
                        @endforeach
                    </div>
                @endif
            </div>

            <div>
                @php
                    $waOrderUrl = \App\Support\Storefront\WhatsApp::url($product->name);
                    $waIcon = '<svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.435 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413z"/></svg>';
                @endphp

                @if ($installments && $price !== null)
                    <div class="product-installment-line">
                        <span class="product-installment-line__label">Peşin fiyatına {{ $installments }} taksit</span>
                        <span class="product-installment-line__amount">{{ \App\Support\Storefront\Money::format($price / $installments) }}</span>
                    </div>
                @endif

                @if ($product->hasFreeShipping())
                    <div class="product-free-shipping" role="status">
                        <span class="product-free-shipping__icon" aria-hidden="true">✓</span>
                        <strong>Bu üründe kargo ücretsiz</strong>
                    </div>
                @endif

                @if ($product->categories->isNotEmpty())
                    <p class="mt-4 text-2xs tracking-wide text-gray-500 uppercase">{{ $product->categories->pluck('name')->take(2)->implode(' ') }}</p>
                @endif
                @if ($product->brand)
                    <p class="mt-1 text-xs tracking-wide text-gray-500 uppercase">{{ $product->brand->name }}</p>
                @endif
                <h1 class="mt-2 text-[1.75rem] font-medium leading-tight text-gray-950 lg:text-3xl">{{ $product->name }}</h1>
                @if ($product->sku)
                    <p class="mt-2 text-sm text-gray-500">Stok Kodu: {{ $product->sku }}</p>
                @endif

                <div class="product-price-row mt-5">
                    @unless ($pricesVisible)
                        @include('site.partials.dealer-price-notice')
                    @endunless
                    @if ($price !== null)
                        <p class="flex flex-wrap items-baseline gap-3">
                            <span class="text-3xl font-semibold tracking-tight text-gray-950">{{ \App\Support\Storefront\Money::format($price) }}</span>
                            @if ($compare)
                                <span class="text-lg text-gray-400 line-through">{{ \App\Support\Storefront\Money::format($compare) }}</span>
                            @endif
                            @if ($isDealer && $compare)
                                <span class="rounded-full bg-blue-100 px-2 py-0.5 text-xs font-semibold text-blue-800">Bayi fiyatı</span>
                            @endif
                        </p>
                    @endif
                    <span @class([
                        'product-stock-pill',
                        'is-in-stock' => $product->stock_status->isPurchasable(),
                    ])>{{ $product->stock_status->isPurchasable() ? 'Stokta Var' : $product->stock_status->label() }}</span>
                </div>

                @if ($waOrderUrl)
                    <a href="{{ $waOrderUrl }}"
                       class="product-order-whatsapp"
                       target="_blank"
                       rel="noopener noreferrer">
                        WhatsApp'tan Sipariş Ver
                    </a>
                @endif

                @if ($product->short_description)
                    <div class="sf-prose mt-5">{!! \App\Services\Seo\ContentRewriter::html($product->short_description) !!}</div>
                @endif

                @if ($product->type->hasVariations() && $product->variations->isNotEmpty())
                    <div class="mt-6">
                        <label for="variation" class="mb-1.5 block text-sm font-medium">Varyasyon</label>
                        <select id="variation" name="variation_id" form="add-to-cart" class="sf-field">
                            @foreach ($product->variations->where('is_active', true) as $variation)
                                <option value="{{ $variation->id }}">
                                    {{ $variation->label() ?: $variation->sku }}
                                    @if ($pricesVisible && $variation->effectivePrice())
                                        — {{ \App\Support\Storefront\Money::format($pricing->unitPrice($product, $variation)) }}
                                    @endif
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                @if ($product->bulk_quote_enabled)
                    <div class="product-bulk-quote">
                        <span class="product-bulk-quote__icon" aria-hidden="true">%</span>
                        <div class="product-bulk-quote__text">
                            <strong>Toplu alım teklifi</strong>
                            <span>5+ adet için özel fiyat teklifi alın.</span>
                        </div>
                        <a href="/teklif/?product={{ $product->id }}" class="product-bulk-quote__btn">Teklif Al</a>
                    </div>
                @endif

                @if ($pricesVisible)
                <form id="add-to-cart" method="post" action="{{ route('cart.add') }}" class="product-cart-form mt-5">
                    @csrf
                    <input type="hidden" name="product_id" value="{{ $product->id }}">
                    <div class="product-cart-row">
                        <div class="product-qty" data-qty>
                            <button type="button" class="product-qty-btn" data-qty-minus aria-label="Azalt">−</button>
                            <input
                                type="number"
                                name="quantity"
                                value="1"
                                min="1"
                                max="99"
                                class="product-qty-input"
                                aria-label="Adet"
                                inputmode="numeric"
                            >
                            <button type="button" class="product-qty-btn" data-qty-plus aria-label="Artır">+</button>
                        </div>
                        <button type="submit" name="intent" value="cart" class="product-btn-cart" @disabled(! $product->isPurchasable())>
                            {{ $product->isPurchasable() ? 'Sepete Ekle' : 'Stokta yok' }}
                        </button>
                    </div>
                    @if ($product->isPurchasable())
                        <button type="submit" name="intent" value="buy" class="product-btn-buy">Hemen Al</button>
                    @endif
                </form>
                @endif

                <div class="product-extra-link">
                    <button type="button" data-panel-open="ask" class="product-ask-btn">
                        <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M9.5 9.5a2.5 2.5 0 0 1 4.6 1.2c0 1.5-2.1 2-2.1 3.3"/><path stroke-linecap="round" d="M12 17h.01"/></svg>
                        Soru sorun
                    </button>
                    <div class="product-share">
                        <span>Paylaş:</span>
                        <ul>
                            <li>
                                <a href="https://www.facebook.com/sharer/sharer.php?u={{ rawurlencode($seo->canonical) }}" target="_blank" rel="noopener noreferrer" class="share-facebook" aria-label="Facebook">
                                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M14 9h3V6h-3c-2.2 0-4 1.8-4 4v2H7v3h3v7h3v-7h3l1-3h-4v-2c0-.6.4-1 1-1Z"/></svg>
                                </a>
                            </li>
                            <li>
                                <a href="https://twitter.com/intent/tweet?url={{ rawurlencode($seo->canonical) }}&text={{ rawurlencode($product->name) }}" target="_blank" rel="noopener noreferrer" class="share-x" aria-label="X">
                                    <svg viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M17.3 3H20l-6.2 7.1L21 21h-5.6l-4.4-5.8L6 21H3.3l6.6-7.6L3 3h5.7l4 5.3L17.3 3Zm-2 16.2h1.5L8.8 4.7H7.2l8.1 14.5Z"/></svg>
                                </a>
                            </li>
                            <li>
                                <a href="https://wa.me/?text={{ rawurlencode($product->name.' '.$seo->canonical) }}" target="_blank" rel="noopener noreferrer" class="share-whatsapp" aria-label="WhatsApp">
                                    {!! $waIcon !!}
                                </a>
                            </li>
                            <li>
                                <button type="button" data-copy="{{ $seo->canonical }}" class="share-copy" aria-label="Bağlantıyı kopyala">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M9 9V7a3 3 0 0 1 3-3h5a3 3 0 0 1 3 3v5a3 3 0 0 1-3 3h-2"/><rect x="3" y="9" width="11" height="11" rx="3"/></svg>
                                </button>
                            </li>
                        </ul>
                    </div>
                </div>

                <p class="product-usp">
                    <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" d="M3 7h11v10H3z"/><path stroke-linecap="round" d="M14 10h4l3 3v4h-7"/><circle cx="7" cy="18" r="1.5"/><circle cx="17" cy="18" r="1.5"/></svg>
                    {{ $home['usp'] }}
                </p>
            </div>
        </div>

        <div class="product-tabs mt-14" data-tabs>
            <div class="product-tabs-nav" role="tablist">
                <button type="button" data-tab="desc" role="tab" aria-selected="true" class="product-tab is-active">Açıklama</button>
                @if ($product->productAttributes->where('is_visible', true)->isNotEmpty())
                    <button type="button" data-tab="info" role="tab" aria-selected="false" class="product-tab">Ek bilgi</button>
                @endif
                @if (! empty($installmentBanks) || ! empty($installmentRows))
                    <button type="button" data-tab="pay" role="tab" aria-selected="false" class="product-tab">Taksit Seçenekleri</button>
                @endif
                @if (! empty($faqItems))
                    <button type="button" data-tab="faq" role="tab" aria-selected="false" class="product-tab">Sık Sorulan Sorular</button>
                @endif
                <button type="button" data-tab="reviews" role="tab" aria-selected="false" class="product-tab">
                    Yorumlar
                    @if ($product->review_count > 0)
                        ({{ $product->review_count }})
                    @endif
                </button>
            </div>

            <div data-tab-panel="desc" class="product-tabs-panel mt-8">
                @if ($product->description)
                    <div class="product-description mx-auto max-w-5xl">{!! \App\Services\Seo\ContentRewriter::html($product->description) !!}</div>
                @endif
            </div>

            @if ($product->productAttributes->where('is_visible', true)->isNotEmpty())
                <div data-tab-panel="info" hidden class="product-tabs-panel mt-8 mx-auto max-w-3xl">
                    <dl class="divide-y divide-gray-100 border-y border-gray-100">
                        @foreach ($product->productAttributes as $attribute)
                            @if ($attribute->is_visible)
                                <div class="grid grid-cols-3 gap-4 py-3 text-sm">
                                    <dt class="text-gray-500">{{ $attribute->displayName() }}</dt>
                                    <dd class="col-span-2 text-gray-900">{{ implode(', ', $attribute->displayValues()) }}</dd>
                                </div>
                            @endif
                        @endforeach
                    </dl>
                </div>
            @endif

            @if (! empty($installmentBanks) || ! empty($installmentRows))
                <div data-tab-panel="pay" hidden class="product-tabs-panel mt-8 mx-auto max-w-5xl">
                    <h2 class="text-center text-xl font-medium text-gray-950">Taksit Seçenekleri</h2>
                    <p class="mt-2 text-center text-sm text-gray-600">Peşin fiyatına 3 taksit. Diğer vadelerde kart ailesine göre faiz yansıtılabilir.</p>
                    @include('site.partials.installment-table', [
                        'rows' => $installmentRows,
                        'banks' => $installmentBanks,
                    ])
                </div>
            @endif

            @if (! empty($faqItems))
                <div data-tab-panel="faq" hidden class="product-tabs-panel mt-8 mx-auto max-w-3xl">
                    <h2 class="text-center text-xl font-medium text-gray-950">Sık Sorulan Sorular</h2>
                    <div class="mt-4 space-y-3">
                        @foreach ($faqItems as $item)
                            <details class="rounded-theme-base border border-gray-100 p-4">
                                <summary class="cursor-pointer font-medium text-gray-900">{{ $item['question'] }}</summary>
                                <div class="mt-2 text-sm text-gray-600">{!! $item['answer'] !!}</div>
                            </details>
                        @endforeach
                    </div>
                </div>
            @endif

            <div data-tab-panel="reviews" hidden class="product-tabs-panel mt-8 mx-auto max-w-3xl">
                <h2 class="text-center text-xl font-medium text-gray-950">Müşteri yorumları</h2>
                @if ($product->review_count > 0)
                    <p class="mt-2 text-center text-sm text-gray-600">
                        Ortalama {{ number_format((float) $product->average_rating, 1, ',', '.') }} / 5 · {{ $product->review_count }} değerlendirme
                    </p>
                @endif

                <div class="mt-6 space-y-4">
                    @forelse ($product->reviews as $review)
                        <article class="rounded-theme-base border border-gray-100 p-4">
                            <div class="flex items-center justify-between gap-3">
                                <p class="font-medium text-gray-900">{{ $review->author_name }}</p>
                                <p class="text-sm text-amber-600">{{ str_repeat('★', $review->rating) }}{{ str_repeat('☆', 5 - $review->rating) }}</p>
                            </div>
                            @if ($review->title)
                                <p class="mt-1 text-sm font-medium text-gray-800">{{ $review->title }}</p>
                            @endif
                            <p class="mt-2 text-sm text-gray-600">{{ $review->body }}</p>
                        </article>
                    @empty
                        <p class="text-center text-sm text-gray-500">Henüz onaylı yorum yok. İlk yorumu siz yazın.</p>
                    @endforelse
                </div>

                <form method="post" action="{{ route('products.review', $product->slug) }}" class="mt-8 space-y-3 rounded-theme-base border border-gray-100 p-5">
                    @csrf
                    <p class="font-medium text-gray-900">Yorum yazın</p>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <div>
                            <label class="mb-1 block text-sm">Adınız</label>
                            <input name="author_name" value="{{ old('author_name', auth('customer')->user()?->fullName()) }}" class="sf-field" required>
                        </div>
                        <div>
                            <label class="mb-1 block text-sm">E-posta</label>
                            <input type="email" name="email" value="{{ old('email', auth('customer')->user()?->email) }}" class="sf-field">
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm">Puan</label>
                        <select name="rating" class="sf-field" required>
                            @for ($i = 5; $i >= 1; $i--)
                                <option value="{{ $i }}" @selected((int) old('rating', 5) === $i)>{{ $i }} yıldız</option>
                            @endfor
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-sm">Başlık</label>
                        <input name="title" value="{{ old('title') }}" class="sf-field">
                    </div>
                    <div>
                        <label class="mb-1 block text-sm">Yorum</label>
                        <textarea name="body" rows="4" class="w-full rounded-[8px] border border-gray-200 px-3 py-2 text-sm" required>{{ old('body') }}</textarea>
                    </div>
                    <button type="submit" class="sf-btn-primary">Gönder</button>
                </form>
            </div>
        </div>

        @if ($related->isNotEmpty())
            <section class="mt-14">
                <h2 class="text-xl font-medium text-gray-950">Benzer ürünler</h2>
                <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($related as $item)
                        <x-storefront.product-card :product="$item" />
                    @endforeach
                </div>
            </section>
        @endif

        <div class="mt-14">
            @include('site.partials.trust')
        </div>
    </div>

    <div data-lightbox hidden class="product-lightbox" role="dialog" aria-modal="true" aria-label="Ürün görseli">
        <button type="button" data-lightbox-close class="product-lightbox-close" aria-label="Kapat">×</button>
        <button type="button" data-lightbox-prev class="product-lightbox-nav product-lightbox-prev" aria-label="Önceki">‹</button>
        <img data-lightbox-image src="" alt="" class="product-lightbox-image">
        <button type="button" data-lightbox-next class="product-lightbox-nav product-lightbox-next" aria-label="Sonraki">›</button>
    </div>
@endsection

@section('modals')
    <div data-panel="ask" hidden class="fixed inset-x-4 bottom-20 z-50 mx-auto max-w-lg rounded-theme-lg bg-white p-5 shadow-xl lg:inset-auto lg:top-1/2 lg:bottom-auto lg:left-1/2 lg:-translate-x-1/2 lg:-translate-y-1/2">
        <div class="mb-4 flex items-center justify-between">
            <p class="font-medium text-gray-900">Soru sor</p>
            <button type="button" data-panel-close="ask" class="rounded-lg p-2" aria-label="Kapat">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </div>
        <p class="text-sm text-gray-600">{{ $product->name }}</p>
        <form method="post" action="{{ route('contact.store') }}" class="mt-4 space-y-3">
            @csrf
            <input type="hidden" name="product_id" value="{{ $product->id }}">
            <input type="hidden" name="subject" value="{{ config('kosar.contact.product_subject') }}">
            <div class="hidden" aria-hidden="true">
                <label for="ask-website">Website</label>
                <input id="ask-website" type="text" name="website" tabindex="-1" autocomplete="off">
            </div>
            <div>
                <label for="ask-name" class="mb-1 block text-sm font-medium">Adınız</label>
                <input id="ask-name" name="name" value="{{ old('name') }}" class="sf-field" required>
            </div>
            <div class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label for="ask-phone" class="mb-1 block text-sm font-medium">Telefon</label>
                    <input id="ask-phone" name="phone" value="{{ old('phone') }}" class="sf-field" required>
                </div>
                <div>
                    <label for="ask-email" class="mb-1 block text-sm font-medium">E-posta</label>
                    <input id="ask-email" name="email" type="email" value="{{ old('email') }}" class="sf-field" required>
                </div>
            </div>
            <div>
                <label for="ask-message" class="mb-1 block text-sm font-medium">Mesajınız</label>
                <textarea id="ask-message" name="message" rows="4" class="w-full rounded-[8px] border border-gray-200 px-3 py-2 text-sm" required>{{ old('message') }}</textarea>
            </div>
            <label class="flex items-start gap-2 text-sm text-gray-700">
                <input type="checkbox" name="kvkk_accepted" value="1" class="mt-1" required>
                <span>Kişisel verilerimin bu talep kapsamında işlenmesini kabul ediyorum.</span>
            </label>
            <button type="submit" class="sf-btn-primary">Gönder</button>
        </form>
    </div>
@endsection
