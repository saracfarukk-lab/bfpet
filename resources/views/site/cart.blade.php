@extends('site.layouts.app')

@section('content')
    <div class="sf-wrap cart-page py-8 lg:py-10">
        <h1 class="text-2xl font-medium text-gray-950 lg:text-3xl">Sepetiniz</h1>

        @include('site.partials.quick-order-errors')

        @if ($errors->has('cart'))
            <p class="mt-4 rounded-theme-base bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first('cart') }}</p>
        @endif

        @if ($cart === null || $cart->items->isEmpty())
            <p class="mt-6 text-gray-600">Sepetiniz boş.</p>
            <a href="/" class="sf-btn-primary mt-6">Alışverişe devam et</a>
        @else
            <div class="mt-6 grid gap-8 lg:mt-8 lg:grid-cols-3 lg:gap-10">
                <div class="lg:col-span-2">
                    <ul class="cart-lines">
                        @foreach ($cart->items as $item)
                            @php
                                $thumb = $item->variation?->image ?? $item->product?->featuredImage();
                            @endphp
                            <li class="cart-line">
                                <div class="cart-line__main">
                                    <a href="{{ $item->product?->url() }}" class="cart-line__thumb">
                                        @if ($thumb)
                                            <img src="{{ $thumb->url() }}" alt="{{ $thumb->alt ?: $item->product?->name }}" width="80" height="80" loading="lazy" decoding="async">
                                        @endif
                                    </a>
                                    <div class="cart-line__info">
                                        <a href="{{ $item->product?->url() }}" class="cart-line__title">{{ $item->product?->name }}</a>
                                        @if ($item->variation)
                                            <p class="cart-line__meta">{{ $item->variation->label() }}</p>
                                        @endif
                                        <p class="cart-line__unit">Birim: {{ \App\Support\Storefront\Money::format($item->unit_price) }}</p>
                                    </div>
                                </div>

                                <div class="cart-line__controls">
                                    <form method="POST" action="{{ route('cart.update') }}" class="cart-line__qty" data-cart-qty-form>
                                        @csrf
                                        <input type="hidden" name="item_id" value="{{ $item->id }}">
                                        <div class="product-qty cart-line__stepper" data-qty data-qty-autosubmit>
                                            <button type="button" class="product-qty-btn" data-qty-minus aria-label="Azalt">−</button>
                                            <label class="sr-only" for="qty-{{ $item->id }}">Adet</label>
                                            <input
                                                id="qty-{{ $item->id }}"
                                                type="number"
                                                name="quantity"
                                                value="{{ $item->quantity }}"
                                                min="1"
                                                max="99"
                                                class="product-qty-input"
                                                inputmode="numeric"
                                                readonly
                                            >
                                            <button type="button" class="product-qty-btn" data-qty-plus aria-label="Artır">+</button>
                                        </div>
                                    </form>

                                    <p class="cart-line__total">{{ \App\Support\Storefront\Money::format($item->lineTotal()) }}</p>

                                    <form method="POST" action="{{ route('cart.remove') }}" class="cart-line__remove">
                                        @csrf
                                        <input type="hidden" name="item_id" value="{{ $item->id }}">
                                        <button type="submit" class="cart-line__remove-btn">Kaldır</button>
                                    </form>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <aside class="cart-summary">
                    <h2 class="text-lg font-medium text-gray-950">Sipariş özeti</h2>
                    <dl class="mt-4 space-y-2 text-sm">
                        <div class="flex justify-between gap-3"><dt class="text-gray-600">Ara toplam</dt><dd class="font-medium text-gray-950">{{ \App\Support\Storefront\Money::format($totals->subtotal) }}</dd></div>
                        @if ($totals->discount > 0)
                            <div class="flex justify-between gap-3 text-emerald-700"><dt>İndirim</dt><dd>-{{ \App\Support\Storefront\Money::format($totals->discount) }}</dd></div>
                        @endif
                        <div class="flex justify-between gap-3"><dt class="text-gray-600">Kargo</dt><dd class="font-medium text-gray-950">{{ $totals->freeShipping ? 'Ücretsiz' : \App\Support\Storefront\Money::format($totals->shipping) }}</dd></div>
                        <div class="flex justify-between gap-3 border-t border-gray-100 pt-3 text-base font-semibold text-gray-950"><dt>Toplam</dt><dd>{{ \App\Support\Storefront\Money::format($totals->grand) }}</dd></div>
                    </dl>

                    <form method="POST" action="{{ route('cart.coupon') }}" class="mt-6 space-y-2">
                        @csrf
                        <label for="code" class="text-sm font-medium text-gray-900">Kupon</label>
                        <div class="flex gap-2">
                            <input id="code" name="code" value="{{ old('code', $totals->couponCode) }}" class="sf-field min-w-0 flex-1" placeholder="Kod">
                            <button type="submit" class="sf-btn-secondary shrink-0 px-4">Uygula</button>
                        </div>
                        @error('coupon')<p class="text-sm text-red-600">{{ $message }}</p>@enderror
                        @if ($totals->couponError)
                            <p class="text-sm text-red-600">{{ $totals->couponError }}</p>
                        @endif
                    </form>
                    @if ($totals->couponCode && ! $totals->couponError)
                        <form method="POST" action="{{ route('cart.coupon.remove') }}" class="mt-2">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-sm text-gray-500 hover:underline">Kuponu kaldır</button>
                        </form>
                    @endif

                    <a href="{{ route('checkout.show') }}" class="sf-btn-primary mt-6 w-full">Ödemeye geç</a>
                </aside>
            </div>
        @endif

        @if (($related ?? collect())->isNotEmpty())
            <section class="mt-12 lg:mt-14">
                <h2 class="text-xl font-medium text-gray-950">Bunları da beğenebilirsiniz</h2>
                <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach ($related as $item)
                        <x-storefront.product-card :product="$item" />
                    @endforeach
                </div>
            </section>
        @endif
    </div>
@endsection
