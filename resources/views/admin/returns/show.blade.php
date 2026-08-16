@extends('admin.layouts.app')

@section('title', 'İade '.$return->number)

@section('content')
    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h2 class="text-lg font-semibold">{{ $return->number }}</h2>
            <p class="text-sm text-ink-500">
                Sipariş
                <a href="{{ route('admin.orders.show', $return->order) }}" class="text-brand-600 hover:underline">{{ $return->order->number }}</a>
                · {{ $return->created_at?->format('d.m.Y H:i') }}
            </p>
        </div>
        <span class="kg-badge {{ $return->status->badgeClasses() }}">{{ $return->status->label() }}</span>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 space-y-6">
            <div class="kg-card overflow-hidden">
                <table class="kg-table">
                    <thead>
                        <tr>
                            <th>Ürün</th>
                            <th>Adet</th>
                            <th>Birim iade</th>
                            <th>Satır</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($return->items as $item)
                            <tr>
                                <td>{{ $item->orderItem?->name ?? '—' }}</td>
                                <td>{{ $item->quantity }}</td>
                                <td>{{ \App\Support\Storefront\Money::format($item->unit_refund) }}</td>
                                <td>{{ \App\Support\Storefront\Money::format($item->lineTotal()) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="kg-card space-y-2 p-5 text-sm">
                <p><span class="text-ink-500">Neden</span> · {{ $reasons[$return->reason] ?? ($return->reason ?: '—') }}</p>
                <p><span class="text-ink-500">İade tutarı</span> · {{ \App\Support\Storefront\Money::format($return->refund_amount) }}</p>
                <p><span class="text-ink-500">Stok</span> · {{ $return->restock ? 'Tamamlanınca geri eklenecek' : 'Stoğa eklenmeyecek' }}</p>
                @if ($return->customer_note)
                    <p class="border-t border-ink-100 pt-3"><span class="text-ink-500">Müşteri notu</span><br>{{ $return->customer_note }}</p>
                @endif
                @if ($return->admin_note)
                    <p class="border-t border-ink-100 pt-3"><span class="text-ink-500">İç not</span><br>{{ $return->admin_note }}</p>
                @endif
            </div>
        </div>

        <div class="space-y-4">
            @can(\App\Support\Auth\Permissions::ORDERS_MANAGE)
                @if ($return->status->isOpen())
                    <div class="kg-card space-y-3 p-5">
                        <h3 class="font-medium">İşlem</h3>
                        <label class="kg-label" for="admin_note_shared">İç not</label>
                        <textarea id="admin_note_shared" rows="3" class="kg-field h-24" placeholder="İsteğe bağlı">{{ old('admin_note') }}</textarea>
                        @error('status')<p class="kg-error">{{ $message }}</p>@enderror

                        <div class="flex flex-col gap-2">
                            @if ($return->status === \App\Enums\ReturnStatus::Requested)
                                <form method="POST" action="{{ route('admin.returns.approve', $return) }}" class="js-return-action">
                                    @csrf
                                    <input type="hidden" name="admin_note" value="">
                                    <button class="kg-btn-primary w-full">Onayla</button>
                                </form>
                                <form method="POST" action="{{ route('admin.returns.reject', $return) }}" class="js-return-action">
                                    @csrf
                                    <input type="hidden" name="admin_note" value="">
                                    <button class="kg-btn-danger w-full">Reddet</button>
                                </form>
                                <form method="POST" action="{{ route('admin.returns.cancel', $return) }}" class="js-return-action">
                                    @csrf
                                    <input type="hidden" name="admin_note" value="">
                                    <button class="kg-btn-secondary w-full">İptal</button>
                                </form>
                            @endif

                            @if ($return->status === \App\Enums\ReturnStatus::Approved)
                                <form method="POST" action="{{ route('admin.returns.receive', $return) }}" class="js-return-action">
                                    @csrf
                                    <input type="hidden" name="admin_note" value="">
                                    <button class="kg-btn-secondary w-full">Ürün alındı</button>
                                </form>
                                <form method="POST" action="{{ route('admin.returns.complete', $return) }}" class="js-return-action">
                                    @csrf
                                    <input type="hidden" name="admin_note" value="">
                                    <button class="kg-btn-primary w-full">İadeyi tamamla</button>
                                </form>
                                <form method="POST" action="{{ route('admin.returns.cancel', $return) }}" class="js-return-action">
                                    @csrf
                                    <input type="hidden" name="admin_note" value="">
                                    <button class="kg-btn-secondary w-full">İptal</button>
                                </form>
                            @endif

                            @if ($return->status === \App\Enums\ReturnStatus::Received)
                                <form method="POST" action="{{ route('admin.returns.complete', $return) }}" class="js-return-action">
                                    @csrf
                                    <input type="hidden" name="admin_note" value="">
                                    <button class="kg-btn-primary w-full">İadeyi tamamla</button>
                                </form>
                            @endif
                        </div>
                    </div>
                    <script>
                        document.querySelectorAll('.js-return-action').forEach(function (form) {
                            form.addEventListener('submit', function () {
                                var note = document.getElementById('admin_note_shared');
                                var input = form.querySelector('input[name="admin_note"]');
                                if (note && input) input.value = note.value;
                            });
                        });
                    </script>
                @endif
            @endcan

            <div class="kg-card space-y-2 p-5 text-sm text-ink-500">
                <p>Oluşturan · {{ $return->creator?->name ?? '—' }}</p>
                @if ($return->resolved_at)
                    <p>Çözen · {{ $return->resolver?->name ?? '—' }} · {{ $return->resolved_at->format('d.m.Y H:i') }}</p>
                @endif
                <a href="{{ route('admin.returns.index') }}" class="inline-block text-brand-600 hover:underline">Listeye dön</a>
            </div>
        </div>
    </div>
@endsection
