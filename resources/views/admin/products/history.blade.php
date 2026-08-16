@extends('admin.layouts.app')

@section('title', 'Geçmiş · '.$product->name)

@section('content')
    <div class="admin-toolbar mb-5">
        <div class="admin-page-intro">
            <h2 class="text-lg font-semibold text-ink-900">Ürün geçmişi</h2>
            <p class="text-sm text-ink-500">
                <a href="{{ route('admin.products.edit', $product) }}" class="text-brand-600 hover:underline">{{ $product->name }}</a>
                · fiyat, stok, durum ve stok hareketleri
            </p>
        </div>
        <div class="admin-toolbar__actions">
            <a href="{{ route('admin.products.edit', $product) }}" class="kg-btn-secondary">Ürüne dön</a>
        </div>
    </div>

    <div class="kg-card divide-y divide-ink-100 overflow-hidden">
        @forelse ($timeline as $row)
            <div class="px-5 py-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0">
                        <p class="font-medium text-ink-900">{{ $row['title'] }}</p>
                        <p class="mt-1 text-xs text-ink-500">
                            {{ $row['actor'] }}
                            @if ($row['at']) · {{ $row['at']->format('d.m.Y H:i') }} @endif
                            @if ($row['note']) · {{ $row['note'] }} @endif
                        </p>
                    </div>
                    <span class="kg-badge {{ $row['kind'] === 'stock' ? 'bg-amber-100 text-amber-800' : 'bg-ink-100 text-ink-700' }}">
                        {{ $row['kind'] === 'stock' ? 'Stok' : 'Değişiklik' }}
                    </span>
                </div>
                @if ($row['changes'] !== [])
                    <ul class="mt-3 space-y-1 text-sm text-ink-700">
                        @foreach ($row['changes'] as $change)
                            <li>
                                <span class="text-ink-500">{{ $change['label'] }}</span>
                                · {{ $change['from'] }} → <span class="font-medium">{{ $change['to'] }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @empty
            <div class="admin-empty py-12">Henüz kayıtlı değişiklik yok.</div>
        @endforelse
    </div>
@endsection
