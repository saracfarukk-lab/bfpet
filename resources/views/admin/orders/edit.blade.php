@extends('admin.layouts.app')

@section('title', 'Sipariş düzenle · '.$order->number)

@section('content')
    <form method="POST" action="{{ route('admin.orders.update', $order) }}" class="space-y-6">
        @csrf
        @method('PUT')

        <div class="grid gap-6 lg:grid-cols-2">
            <section class="kg-card space-y-4 p-5">
                <h2 class="font-semibold">Müşteri</h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="kg-label">Ad</label>
                        <input name="first_name" class="kg-field" value="{{ old('first_name', $billing['first_name'] ?? '') }}" required>
                    </div>
                    <div>
                        <label class="kg-label">Soyad</label>
                        <input name="last_name" class="kg-field" value="{{ old('last_name', $billing['last_name'] ?? '') }}" required>
                    </div>
                    <div>
                        <label class="kg-label">E-posta</label>
                        <input type="email" name="email" class="kg-field" value="{{ old('email', $billing['email'] ?? '') }}" required>
                    </div>
                    <div>
                        <label class="kg-label">Telefon</label>
                        <input name="phone" class="kg-field" value="{{ old('phone', $billing['phone'] ?? '') }}">
                    </div>
                </div>
            </section>
            <section class="kg-card space-y-4 p-5">
                <h2 class="font-semibold">Adres</h2>
                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="kg-label">Adres</label>
                        <input name="address_line_1" class="kg-field" value="{{ old('address_line_1', $billing['address_line_1'] ?? '') }}" required>
                    </div>
                    <div class="sm:col-span-2">
                        <label class="kg-label">Adres 2</label>
                        <input name="address_line_2" class="kg-field" value="{{ old('address_line_2', $billing['address_line_2'] ?? '') }}">
                    </div>
                    <div>
                        <label class="kg-label">İl</label>
                        <input name="city" class="kg-field" value="{{ old('city', $billing['city'] ?? '') }}" required>
                    </div>
                    <div>
                        <label class="kg-label">İlçe</label>
                        <input name="state" class="kg-field" value="{{ old('state', $billing['state'] ?? '') }}">
                    </div>
                    <div>
                        <label class="kg-label">Posta</label>
                        <input name="postcode" class="kg-field" value="{{ old('postcode', $billing['postcode'] ?? '') }}">
                    </div>
                    <div>
                        <label class="kg-label">Ülke</label>
                        <input name="country" class="kg-field" value="{{ old('country', $billing['country'] ?? 'TR') }}">
                    </div>
                </div>
            </section>
        </div>

        <section class="kg-card space-y-4 p-5">
            <h2 class="font-semibold">Ürünler</h2>
            <div class="space-y-3">
                @foreach ($order->items as $index => $item)
                    <div class="grid gap-3 rounded-lg border border-ink-100 p-3 lg:grid-cols-[auto_minmax(0,1fr)_6rem_8rem_auto]">
                        <label class="flex items-center gap-2 text-xs text-ink-500">
                            <input type="checkbox" name="items[{{ $index }}][remove]" value="1"> Sil
                        </label>
                        <input type="hidden" name="items[{{ $index }}][id]" value="{{ $item->id }}">
                        <div>
                            <p class="font-medium">{{ $item->name }}</p>
                            <p class="text-xs text-ink-500">{{ $item->sku }}</p>
                        </div>
                        <input type="number" min="1" name="items[{{ $index }}][quantity]" value="{{ old("items.$index.quantity", $item->quantity) }}" class="kg-field" required>
                        <input type="number" step="0.01" min="0" name="items[{{ $index }}][unit_price]" value="{{ old("items.$index.unit_price", $item->unit_price) }}" class="kg-field" required>
                    </div>
                @endforeach
            </div>
            @error('order')<p class="kg-error">{{ $message }}</p>@enderror
        </section>

        <section class="kg-card grid gap-4 p-5 lg:grid-cols-4">
            <div>
                <label class="kg-label">Ödeme</label>
                <select name="payment_method" class="kg-field" required>
                    @foreach ($paymentMethods as $method)
                        <option value="{{ $method->value }}" @selected(old('payment_method', $order->payment_method) === $method->value)>{{ $method->title() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="kg-label">Durum</label>
                <select name="status" class="kg-field" required>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(old('status', $order->status->value) === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="kg-label">İndirim</label>
                <input type="number" step="0.01" min="0" name="discount_total" value="{{ old('discount_total', $order->discount_total) }}" class="kg-field">
            </div>
            <div>
                <label class="kg-label">Kargo</label>
                <input type="number" step="0.01" min="0" name="shipping_total" value="{{ old('shipping_total', $order->shipping_total) }}" class="kg-field">
            </div>
            <div class="lg:col-span-4">
                <label class="kg-label">Müşteri notu</label>
                <textarea name="customer_note" rows="2" class="kg-field">{{ old('customer_note', $order->customer_note) }}</textarea>
            </div>
        </section>

        <div class="flex flex-wrap gap-3">
            <button class="kg-btn-primary">Kaydet</button>
            <a href="{{ route('admin.orders.show', $order) }}" class="kg-btn-secondary">İptal</a>
        </div>
    </form>
@endsection
