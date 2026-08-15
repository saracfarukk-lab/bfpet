@extends('admin.layouts.app')

@section('title', 'Yorumlar')

@section('content')
    <div class="kg-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="kg-table">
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
                                <div class="inline-flex gap-2">
                                    @unless ($review->approved)
                                        <form method="POST" action="{{ route('admin.reviews.approve', $review) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button class="kg-btn-secondary text-xs">Onayla</button>
                                        </form>
                                    @endunless
                                    <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}" data-confirm="Yorum silinsin mi?">
                                        @csrf
                                        @method('DELETE')
                                        <button class="kg-btn-danger text-xs">Sil</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-ink-500">Yorum yok.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $reviews->links() }}</div>
@endsection
