@extends('admin.layouts.app')

@section('title', 'Terk Edilen Sepetler')

@section('content')
    <x-admin.page-intro title="Terk edilen sepetler" meta="Son 2 saatten uzun süredir güncellenmeyen ve ürün içeren sepetler" />

    <x-admin.list-card title="Liste" :meta="number_format($carts->total(), 0, ',', '.').' sepet'">
        <table class="kg-table kg-table-dense">
            <thead>
                <tr>
                    <th>Müşteri</th>
                    <th>Kalem</th>
                    <th>Son aktivite</th>
                    <th>Ürünler</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($carts as $cart)
                    <tr>
                        <td>
                            @if ($cart->customer)
                                <a href="{{ route('admin.customers.show', $cart->customer) }}" class="font-medium text-brand-600 hover:underline">
                                    {{ $cart->customer->fullName() }}
                                </a>
                                <div class="text-xs text-ink-500">{{ $cart->customer->email }}</div>
                            @else
                                <span class="text-ink-500">Misafir</span>
                                <div class="text-xs text-ink-400">{{ Str::limit($cart->token, 16) }}</div>
                            @endif
                        </td>
                        <td class="tabular-nums">{{ $cart->items_count }}</td>
                        <td class="text-ink-500">{{ $cart->last_activity_at?->diffForHumans() }}</td>
                        <td class="text-sm text-ink-600">
                            {{ $cart->items->take(3)->map(fn ($item) => $item->product?->name)->filter()->implode(', ') }}
                            @if ($cart->items->count() > 3) … @endif
                        </td>
                    </tr>
                @empty
                    <x-admin.empty-row colspan="4" title="Terk edilen sepet yok" />
                @endforelse
            </tbody>
        </table>
    </x-admin.list-card>
    <div class="mt-4">{{ $carts->links() }}</div>
@endsection
