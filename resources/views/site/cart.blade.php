@extends('site.layouts.app')

@section('content')
    <div class="sf-wrap py-10">
        <h1 class="text-3xl font-medium text-gray-950">Sepetiniz</h1>

        @if ($errors->has('cart'))
            <p class="mt-4 rounded-theme-base bg-red-50 px-4 py-3 text-sm text-red-700">{{ $errors->first('cart') }}</p>
        @endif

        @if ($cart === null || $cart->items->isEmpty())
            <p class="mt-6 text-gray-600">Sepetiniz boş.</p>
            <a href="/" class="sf-btn-primary mt-6">Alışverişe devam et</a>
        @else
            <div class="mt-8 grid gap-10 lg:grid-cols-3">
                <div class="lg:col-span-2">
                    <ul class="divide-y divide-gray-100 border-y border-gray-100">
                        @foreach ($cart->items as $item)
                            @php
                                $thumb = $item->variation?->image ?? $item->product?->featuredImage();
                            @endphp
                            <li class="flex flex-wrap items-center gap-4 py-5">
                                <a href="{{ $item->product?->url() }}" class="h-20 w-20 shrink-0 overflow-hidden rounded-theme-sm bg-gray-50">
                                    @if ($thumb)
                                        <img src="{{ $thumb->url() }}" alt="{{ $thumb->alt ?: $item->product?->name }}" class="h-full w-full object-cover">
                                    @endif
                                </a>
                                <div class="min-w-0 flex-1">
                                    <a href="{{ $item->product?->url() }}" class="font-medium text-gray-950 hover:underline">{{ $item->product?->name }}</a>
                                    @if ($item->variation)
                                        <p class="text-sm text-gray-500">{{ $item->variation->label() }}</p>
                                    @endif
                                    <p class="mt-1 text-sm text-gray-600">{{ \App\Support\Storefront\Money::format($item->unit_price) }}</p>
                                </div>
                                <form method="POST" action="{{ route('cart.update') }}" class="flex items-center gap-2">
                                    @csrf
                                    <input type="hidden" name="item_id" value="{{ $item->id }}">
                                    <input type="number" name="quantity" value="{{ $item->quantity }}" min="1" max="99" class="sf-field w-20">
                                    <button type="submit" class="text-sm text-gray-600 hover:underline">Güncelle</button>
                                </form>
                                <p class="w-28 text-right font-medium">{{ \App\Support\Storefront\Money::format($item->lineTotal()) }}</p>
                                <form method="POST" action="{{ route('cart.remove') }}">
                                    @csrf
                                    <input type="hidden" name="item_id" value="{{ $item->id }}">
                                    <button type="submit" class="text-sm text-red-600 hover:underline">Kaldır</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                </div>

                <aside class="h-fit rounded-theme-base border border-gray-100 p-6">
                    <h2 class="text-lg font-medium">Sipariş özeti</h2>
                    <dl class="mt-4 space-y-2 text-sm">
                        <div class="flex justify-between"><dt>Ara toplam</dt><dd>{{ \App\Support\Storefront\Money::format($totals->subtotal) }}</dd></div>
                        @if ($totals->discount > 0)
                            <div class="flex justify-between text-emerald-700"><dt>İndirim</dt><dd>-{{ \App\Support\Storefront\Money::format($totals->discount) }}</dd></div>
                        @endif
                        <div class="flex justify-between"><dt>Kargo</dt><dd>{{ $totals->freeShipping ? 'Ücretsiz' : \App\Support\Storefront\Money::format($totals->shipping) }}</dd></div>
                        <div class="flex justify-between text-base font-semibold"><dt>Toplam</dt><dd>{{ \App\Support\Storefront\Money::format($totals->grand) }}</dd></div>
                    </dl>
                    @if ($totals->installments)
                        @include('site.partials.installment-table', ['rows' => $installmentRows ?? []])
                    @endif

                    <form method="POST" action="{{ route('cart.coupon') }}" class="mt-6 space-y-2">
                        @csrf
                        <label for="code" class="text-sm font-medium">Kupon</label>
                        <div class="flex gap-2">
                            <input id="code" name="code" value="{{ old('code', $totals->couponCode) }}" class="sf-field" placeholder="Kod">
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
            <section class="mt-14">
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
