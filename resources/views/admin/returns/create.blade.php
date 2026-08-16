@extends('admin.layouts.app')

@section('title', 'Yeni iade')

@section('content')
    <div class="mb-5">
        <h2 class="text-lg font-semibold text-ink-900">Yeni iade talebi</h2>
        <p class="text-sm text-ink-500">İşlemdeki / tamamlanmış siparişlerden kısmi veya tam iade</p>
    </div>

    @unless ($order)
        <form method="GET" class="kg-card max-w-xl space-y-4 p-5">
            <div>
                <label class="kg-label" for="order_id">Sipariş ID</label>
                <input id="order_id" type="number" name="order_id" class="kg-field" required placeholder="Sipariş kimliği" value="{{ request('order_id') }}">
                <p class="mt-2 text-xs text-ink-500">Sipariş detayından «İade aç» ile de gelebilirsiniz.</p>
            </div>
            <button class="kg-btn-primary">Devam</button>
        </form>
    @else
        @if (! in_array($order->status, $eligibleStatuses, true))
            <div class="kg-card p-5 text-sm text-red-700">
                Bu sipariş durumunda ({{ $order->status->label() }}) iade açılamaz.
                <a href="{{ route('admin.orders.show', $order) }}" class="ml-2 text-brand-600 hover:underline">Siparişe dön</a>
            </div>
        @else
            <form method="POST" action="{{ route('admin.returns.store') }}" class="space-y-5">
                @csrf
                <input type="hidden" name="order_id" value="{{ $order->id }}">

                <div class="kg-card space-y-2 p-5 text-sm">
                    <p><span class="text-ink-500">Sipariş</span> ·
                        <a href="{{ route('admin.orders.show', $order) }}" class="font-medium text-brand-600 hover:underline">{{ $order->number }}</a>
                    </p>
                    <p><span class="text-ink-500">Durum</span> · {{ $order->status->label() }}</p>
                    <p><span class="text-ink-500">Müşteri</span> · {{ $order->customerName() }}</p>
                </div>

                <div class="kg-card overflow-hidden">
                    <table class="kg-table">
                        <thead>
                            <tr>
                                <th>Ürün</th>
                                <th>Sipariş</th>
                                <th>İade edilebilir</th>
                                <th>İade adedi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($order->items as $item)
                                @php $avail = (int) ($returnable[$item->id] ?? 0); @endphp
                                <tr>
                                    <td>
                                        {{ $item->name }}
                                        <div class="text-xs text-ink-500">{{ $item->sku }}</div>
                                        <input type="hidden" name="lines[{{ $loop->index }}][order_item_id]" value="{{ $item->id }}">
                                    </td>
                                    <td>{{ $item->quantity }}</td>
                                    <td>{{ $avail }}</td>
                                    <td>
                                        <input
                                            type="number"
                                            name="lines[{{ $loop->index }}][quantity]"
                                            class="kg-field w-24"
                                            min="0"
                                            max="{{ $avail }}"
                                            value="{{ old('lines.'.$loop->index.'.quantity', 0) }}"
                                            @disabled($avail < 1)
                                        >
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                @error('lines')<p class="kg-error">{{ $message }}</p>@enderror

                <div class="kg-card grid gap-4 p-5 md:grid-cols-2">
                    <div>
                        <label class="kg-label" for="reason">Neden</label>
                        <select id="reason" name="reason" class="kg-field">
                            <option value="">—</option>
                            @foreach ($reasons as $key => $label)
                                <option value="{{ $key }}" @selected(old('reason') === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="flex items-end">
                        <label class="flex items-center gap-2 text-sm">
                            <input type="hidden" name="restock" value="0">
                            <input type="checkbox" name="restock" value="1" @checked(old('restock', true))>
                            Tamamlanınca stoğa geri ekle
                        </label>
                    </div>
                    <div class="md:col-span-2">
                        <label class="kg-label" for="customer_note">Müşteri notu</label>
                        <textarea id="customer_note" name="customer_note" rows="2" class="kg-field">{{ old('customer_note') }}</textarea>
                    </div>
                    <div class="md:col-span-2">
                        <label class="kg-label" for="admin_note">İç not</label>
                        <textarea id="admin_note" name="admin_note" rows="2" class="kg-field">{{ old('admin_note') }}</textarea>
                    </div>
                </div>

                <div class="flex flex-wrap gap-3">
                    <button class="kg-btn-primary">İade talebi oluştur</button>
                    <a href="{{ route('admin.returns.index') }}" class="kg-btn-secondary">İptal</a>
                </div>
            </form>
        @endif
    @endunless
@endsection
