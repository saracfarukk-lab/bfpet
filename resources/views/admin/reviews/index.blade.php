@extends('admin.layouts.app')

@section('title', 'Yorumlar')

@section('content')
    <x-admin.page-intro title="Yorumlar" :meta="'Ürün değerlendirmeleri · '.number_format($reviews->total(), 0, ',', '.').' kayıt'" />

    <div class="admin-status-chips mb-5">
        <a href="{{ route('admin.reviews.index', request()->except('approved', 'page')) }}"
           @class(['admin-status-chip', 'is-active' => ! request()->filled('approved')])>
            Tümü
        </a>
        <a href="{{ route('admin.reviews.index', array_merge(request()->except('page'), ['approved' => '0'])) }}"
           @class(['admin-status-chip', 'is-active' => request('approved') === '0'])>
            Bekliyor
        </a>
        <a href="{{ route('admin.reviews.index', array_merge(request()->except('page'), ['approved' => '1'])) }}"
           @class(['admin-status-chip', 'is-active' => request('approved') === '1'])>
            Onaylı
        </a>
    </div>

    <x-admin.list-card title="Liste" :meta="$reviews->firstItem() ? $reviews->firstItem().'–'.$reviews->lastItem().' / '.number_format($reviews->total(), 0, ',', '.') : '0 kayıt'">
        <table class="kg-table kg-table-dense">
            <thead>
                <tr>
                    <th>Ürün</th>
                    <th>Yazar</th>
                    <th>Puan</th>
                    <th>Yorum</th>
                    <th>Durum</th>
                    <th class="text-right">İşlem</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($reviews as $review)
                    <tr>
                        <td>
                            @if ($review->product)
                                <a href="{{ route('admin.products.edit', $review->product) }}" class="font-medium text-brand-600 hover:underline">
                                    {{ $review->product->name }}
                                </a>
                            @else
                                —
                            @endif
                        </td>
                        <td>
                            <div>{{ $review->author_name }}</div>
                            <div class="text-xs text-ink-500">{{ $review->email }}</div>
                        </td>
                        <td class="tabular-nums">{{ $review->rating }}/5</td>
                        <td class="max-w-sm text-sm">
                            @if ($review->title)<div class="font-medium">{{ $review->title }}</div>@endif
                            {{ Str::limit($review->body, 120) }}
                        </td>
                        <td>
                            @if ($review->approved)
                                <span class="kg-badge bg-emerald-100 text-emerald-800">Onaylı</span>
                            @else
                                <span class="kg-badge bg-amber-100 text-amber-800">Bekliyor</span>
                            @endif
                        </td>
                        <td class="text-right">
                            <div class="admin-row-actions">
                                @unless ($review->approved)
                                    <form method="POST" action="{{ route('admin.reviews.approve', $review) }}" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button class="kg-btn-secondary px-2 py-1 text-xs">Onayla</button>
                                    </form>
                                @endunless
                                <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}" class="inline" data-confirm="Yorum silinsin mi?">
                                    @csrf
                                    @method('DELETE')
                                    <button class="kg-btn-danger px-2 py-1 text-xs">Sil</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <x-admin.empty-row colspan="6" title="Yorum yok" description="Bekleyen veya onaylı yorum bulunmuyor." />
                @endforelse
            </tbody>
        </table>
    </x-admin.list-card>
    <div class="mt-4">{{ $reviews->links() }}</div>
@endsection
