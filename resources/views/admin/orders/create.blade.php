@extends('admin.layouts.app')

@section('title', 'Yeni Sipariş')

@section('content')
    <form method="POST" action="{{ route('admin.orders.store') }}" class="space-y-6" data-order-create>
        @csrf

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="kg-card space-y-4 p-5">
                <h2 class="text-base font-semibold">Müşteri</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="kg-label">Ad</label>
                        <input name="first_name" value="{{ old('first_name') }}" class="kg-field" required>
                    </div>
                    <div>
                        <label class="kg-label">Soyad</label>
                        <input name="last_name" value="{{ old('last_name') }}" class="kg-field" required>
                    </div>
                    <div>
                        <label class="kg-label">E-posta</label>
                        <input type="email" name="email" value="{{ old('email') }}" class="kg-field" required>
                    </div>
                    <div>
                        <label class="kg-label">Telefon</label>
                        <input name="phone" value="{{ old('phone') }}" class="kg-field">
                    </div>
                </div>
            </section>

            <section class="kg-card space-y-4 p-5">
                <h2 class="text-base font-semibold">Adres</h2>
                <div class="grid gap-4 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="kg-label">Adres</label>
                        <input name="address_line_1" value="{{ old('address_line_1') }}" class="kg-field" required>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="kg-label">Adres 2</label>
                        <input name="address_line_2" value="{{ old('address_line_2') }}" class="kg-field">
                    </div>
                    <div>
                        <label class="kg-label">İl</label>
                        <input name="city" value="{{ old('city') }}" class="kg-field" required>
                    </div>
                    <div>
                        <label class="kg-label">İlçe</label>
                        <input name="state" value="{{ old('state') }}" class="kg-field">
                    </div>
                    <div>
                        <label class="kg-label">Posta kodu</label>
                        <input name="postcode" value="{{ old('postcode') }}" class="kg-field">
                    </div>
                    <div>
                        <label class="kg-label">Ülke</label>
                        <input name="country" value="{{ old('country', 'TR') }}" class="kg-field" maxlength="2">
                    </div>
                </div>
            </section>
        </div>

        <section class="kg-card space-y-4 p-5">
            <div class="flex items-center justify-between gap-3">
                <h2 class="text-base font-semibold">Ürünler</h2>
                <button type="button" class="kg-btn-secondary text-xs" data-add-line>Satır ekle</button>
            </div>
            <div class="space-y-3" data-order-lines>
                @php $oldItems = old('items', [['product_id' => '', 'quantity' => 1, 'unit_price' => '']]); @endphp
                @foreach ($oldItems as $index => $item)
                    <div class="grid gap-3 rounded-lg border border-ink-100 p-3 lg:grid-cols-[minmax(0,1fr)_6rem_8rem_auto]" data-order-line>
                        <select name="items[{{ $index }}][product_id]" class="kg-field" required data-product-select>
                            <option value="">Ürün seçin</option>
                            @foreach ($products as $product)
                                <option value="{{ $product->id }}"
                                        data-price="{{ $product->catalogPrice() }}"
                                        @selected((int) ($item['product_id'] ?? 0) === $product->id)>
                                    {{ $product->name }} @if($product->sku) ({{ $product->sku }}) @endif
                                </option>
                            @endforeach
                        </select>
                        <input type="number" min="1" name="items[{{ $index }}][quantity]" value="{{ $item['quantity'] ?? 1 }}" class="kg-field" required>
                        <input type="number" step="0.01" min="0" name="items[{{ $index }}][unit_price]" value="{{ $item['unit_price'] ?? '' }}" class="kg-field" placeholder="Fiyat" data-unit-price>
                        <button type="button" class="kg-btn-danger text-xs" data-remove-line>Sil</button>
                    </div>
                @endforeach
            </div>
            @error('order')<p class="kg-error">{{ $message }}</p>@enderror
            @error('items')<p class="kg-error">{{ $message }}</p>@enderror
        </section>

        <section class="kg-card grid gap-4 p-5 lg:grid-cols-4">
            <div>
                <label class="kg-label">Ödeme yöntemi</label>
                <select name="payment_method" class="kg-field" required>
                    @foreach ($paymentMethods as $method)
                        <option value="{{ $method->value }}" @selected(old('payment_method', 'paytr') === $method->value)>{{ $method->title() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="kg-label">Durum</label>
                <select name="status" class="kg-field" required>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(old('status', 'processing') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="kg-label">İndirim (TL)</label>
                <input type="number" step="0.01" min="0" name="discount_total" value="{{ old('discount_total', 0) }}" class="kg-field">
            </div>
            <div>
                <label class="kg-label">Kargo (TL)</label>
                <input type="number" step="0.01" min="0" name="shipping_total" value="{{ old('shipping_total', $defaultShipping) }}" class="kg-field">
            </div>
            <div class="lg:col-span-4">
                <label class="kg-label">Müşteri notu</label>
                <textarea name="customer_note" rows="2" class="kg-field">{{ old('customer_note') }}</textarea>
            </div>
        </section>

        <div class="flex flex-wrap gap-3">
            <button class="kg-btn-primary">Siparişi oluştur</button>
            <a href="{{ route('admin.orders.index') }}" class="kg-btn-secondary">İptal</a>
        </div>
    </form>

    <template id="order-line-template">
        <div class="grid gap-3 rounded-lg border border-ink-100 p-3 lg:grid-cols-[minmax(0,1fr)_6rem_8rem_auto]" data-order-line>
            <select name="items[__INDEX__][product_id]" class="kg-field" required data-product-select>
                <option value="">Ürün seçin</option>
                @foreach ($products as $product)
                    <option value="{{ $product->id }}" data-price="{{ $product->catalogPrice() }}">
                        {{ $product->name }} @if($product->sku) ({{ $product->sku }}) @endif
                    </option>
                @endforeach
            </select>
            <input type="number" min="1" name="items[__INDEX__][quantity]" value="1" class="kg-field" required>
            <input type="number" step="0.01" min="0" name="items[__INDEX__][unit_price]" value="" class="kg-field" placeholder="Fiyat" data-unit-price>
            <button type="button" class="kg-btn-danger text-xs" data-remove-line>Sil</button>
        </div>
    </template>
@endsection
