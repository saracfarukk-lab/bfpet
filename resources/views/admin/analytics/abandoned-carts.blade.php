@extends('admin.layouts.app')

@section('title', 'Terk Edilen Sepetler')

@section('content')
    <p class="mb-6 text-sm text-ink-500">Son 2 saatten uzun süredir güncellenmeyen ve ürün içeren sepetler.</p>

    <div class="kg-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="kg-table">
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
                        <tr><td colspan="4" class="py-8 text-center text-ink-500">Terk edilen sepet yok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $carts->links() }}</div>
@endsection
