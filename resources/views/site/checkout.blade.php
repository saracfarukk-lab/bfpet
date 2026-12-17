@extends('site.layouts.app')

@php
    $b = old('billing', $billing);
    $s = old('shipping', $shipping);
@endphp

@section('content')
    <div class="sf-wrap py-10">
        <h1 class="text-3xl font-medium text-gray-950">Ödeme</h1>
        <p class="mt-2 text-sm text-gray-500">Siparişiniz kaydedildikten sonra kart veya EFT tahsilatı bir sonraki adımda tamamlanır. Stok bu aşamada rezerve edilir.</p>

        @if (! $customer)
            <p class="mt-4 text-sm text-gray-600">
                Hesabınız var mı?
                <a href="{{ route('account.login', ['redirect' => '/odeme/']) }}" class="underline">Giriş yapın</a>
                veya
                <a href="{{ route('account.register', ['redirect' => '/odeme/']) }}" class="underline">üye olun</a>.
                Misafir olarak da sipariş verebilirsiniz.
            </p>
        @endif

        <form method="POST" action="{{ route('checkout.store') }}" class="mt-8 grid gap-10 lg:grid-cols-3">
            @csrf
            <div class="space-y-8 lg:col-span-2">
                <section>
                    <h2 class="text-lg font-medium">Fatura bilgileri</h2>
                    @include('site.partials.address-fields', ['prefix' => 'billing', 'values' => $b, 'cities' => $cities])
                    @error('billing.city')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                    @error('billing.email')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                </section>

                <section>
                    <label class="flex items-center gap-2 text-sm">
                        <input type="checkbox" name="ship_to_different" value="1" data-reveal="shipping-fields" @checked(old('ship_to_different'))>
                        Farklı teslimat adresine gönder
                    </label>
                    <div id="shipping-fields" class="mt-4" @unless(old('ship_to_different')) hidden @endunless>
                        <h2 class="text-lg font-medium">Teslimat adresi</h2>
                        @include('site.partials.address-fields', ['prefix' => 'shipping', 'values' => $s, 'cities' => $cities, 'requireEmail' => false])
                    </div>
                </section>

                @php($corporateDefault = filled($customer?->company_name) && filled($customer?->tax_number))
                <section>
                    <h2 class="text-lg font-medium">Kurumsal fatura</h2>
                    <label class="mt-3 flex items-center gap-2 text-sm">
                        <input type="checkbox" name="is_corporate" value="1" data-reveal="corporate-fields" @checked(old('is_corporate', $corporateDefault))>
                        Kurumsal fatura istiyorum
                    </label>
                    <div id="corporate-fields" class="mt-4 grid gap-4 sm:grid-cols-2" @unless(old('is_corporate', $corporateDefault)) hidden @endunless>
                        <input name="company_title" value="{{ old('company_title', $customer?->company_name) }}" class="sf-field" placeholder="Firma unvanı">
                        <input name="tax_office" value="{{ old('tax_office', $customer?->tax_office) }}" class="sf-field" placeholder="Vergi dairesi">
                        <input name="tax_number" value="{{ old('tax_number', $customer?->tax_number) }}" class="sf-field" placeholder="Vergi no">
                        <input name="invoice_address" value="{{ old('invoice_address') }}" class="sf-field sm:col-span-2" placeholder="Fatura adresi">
                        @error('company_title')<p class="text-sm text-red-600 sm:col-span-2">{{ $message }}</p>@enderror
                    </div>
                </section>

                <section>
                    <h2 class="text-lg font-medium">Ödeme yöntemi</h2>
                    <div class="mt-4 space-y-3">
                        @foreach ($paymentMethods as $method)
                            <label class="flex items-start gap-3 rounded-theme-base border border-gray-100 p-4 text-sm">
                                <input type="radio" name="payment_method" value="{{ $method->value }}" class="mt-0.5"
                                       @checked(old('payment_method', $paymentMethods[0]->value ?? 'nkolay') === $method->value) required>
                                <span>
                                    <span class="font-medium">{{ $method->title() }}</span>
                                    @if ($method->isEft())
                                        <span class="mt-1 block text-gray-500">Havale sonrası sipariş beklemede işlenir.</span>
                                    @endif
                                    @if ($method->isOnAccount() && $credit)
                                        <span class="mt-1 block text-gray-500">
                                            Kullanılabilir limit: {{ \App\Support\Storefront\Money::format($credit['available']) }}
                                            (limit {{ \App\Support\Storefront\Money::format($credit['limit']) }})
                                        </span>
                                        @if ($credit['available'] < (float) $totals->grand)
                                            <span class="mt-1 block text-red-600">Bu siparişin tutarı kullanılabilir limitinizi aşıyor.</span>
                                        @endif
                                    @endif
                                </span>
                            </label>
                        @endforeach
                    </div>
                    @error('payment_method')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                </section>

                <div>
                    <label class="mb-1 block text-sm">Sipariş notu</label>
                    <textarea name="customer_note" rows="3" class="w-full rounded-[8px] border border-gray-200 px-3 py-2 text-sm">{{ old('customer_note') }}</textarea>
                </div>
            </div>

            <aside class="h-fit rounded-theme-base border border-gray-100 p-6 lg:sticky lg:top-6">
                <h2 class="text-lg font-medium">Özet</h2>
                <ul class="mt-4 space-y-3 text-sm">
                    @foreach ($cart->items as $item)
                        <li class="flex justify-between gap-3">
                            <span>{{ $item->product?->name }} × {{ $item->quantity }}</span>
                            <span>{{ \App\Support\Storefront\Money::format($item->lineTotal()) }}</span>
                        </li>
                    @endforeach
                </ul>
                <dl class="mt-4 space-y-1 border-t border-gray-100 pt-4 text-sm">
                    <div class="flex justify-between"><dt>Ara toplam</dt><dd>{{ \App\Support\Storefront\Money::format($totals->subtotal) }}</dd></div>
                    @if ($totals->discount > 0)
                        <div class="flex justify-between"><dt>İndirim</dt><dd>-{{ \App\Support\Storefront\Money::format($totals->discount) }}</dd></div>
                    @endif
                    <div class="flex justify-between"><dt>Kargo</dt><dd>{{ $totals->freeShipping ? 'Ücretsiz' : \App\Support\Storefront\Money::format($totals->shipping) }}</dd></div>
                    <div class="flex justify-between font-semibold"><dt>Toplam</dt><dd>{{ \App\Support\Storefront\Money::format($totals->grand) }}</dd></div>
                </dl>
                @include('site.partials.installment-table', ['rows' => $installmentRows])
                <label class="mt-6 flex items-start gap-2 text-sm">
                    <input type="checkbox" name="accept_terms" value="1" class="mt-1" required>
                    <span>
                        <a href="/gizlilik-politikasi/" class="underline">Satış sözleşmesini</a>
                        ve KVKK aydınlatmasını kabul ediyorum.
                    </span>
                </label>
                @error('accept_terms')<p class="mt-2 text-sm text-red-600">{{ $message }}</p>@enderror
                <button type="submit" class="sf-btn-primary mt-4 w-full">Ödemeye geç</button>
            </aside>
        </form>
    </div>
@endsection
