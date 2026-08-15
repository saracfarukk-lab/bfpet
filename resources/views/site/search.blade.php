@extends('site.layouts.app')

@section('content')
    <div class="sf-wrap py-10">
        <h1 class="text-3xl font-medium text-gray-950">Arama</h1>

        <form method="get" action="/ara/" class="mt-6 flex max-w-xl gap-3">
            <input type="search" name="q" value="{{ $term }}" placeholder="{{ config('kosar.storefront.search_placeholder') }}" class="sf-field">
            <button type="submit" class="sf-btn-primary">Ara</button>
        </form>

        @if ($term === '')
            <p class="mt-8 text-gray-500">Aramak için bir kelime yazın.</p>
        @else
            <p class="mt-8 text-sm text-gray-500">“{{ $term }}” için {{ $products->total() }} sonuç</p>
            <div class="mt-6 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @forelse ($products as $product)
                    <x-storefront.product-card :product="$product" />
                @empty
                    <p class="col-span-full text-gray-500">Eşleşen ürün bulunamadı.</p>
                @endforelse
            </div>
            <div class="mt-10">{{ $products->links() }}</div>
        @endif
    </div>
@endsection
