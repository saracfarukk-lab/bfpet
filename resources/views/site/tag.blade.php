@extends('site.layouts.app')

@section('content')
    <div class="sf-wrap py-8">
        @include('site.partials.breadcrumb', [
            'items' => [[
                'label' => $tag->seo()->breadcrumb_title ?: $tag->name,
                'url' => $tag->url(),
            ]],
        ])

        <div class="mt-6 flex flex-col gap-4 lg:flex-row lg:items-end lg:justify-between">
            <h1 class="text-3xl font-medium text-gray-950">{{ $tag->name }}</h1>
            @include('site.partials.catalog-toolbar')
        </div>

        @if ($tag->description)
            <p class="mt-3 max-w-3xl text-gray-600">{{ $tag->description }}</p>
        @endif

        <div class="mt-8 grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @forelse ($products as $product)
                <x-storefront.product-card :product="$product" />
            @empty
                <p class="col-span-full text-gray-500">Bu etikette henüz ürün yok.</p>
            @endforelse
        </div>

        <div class="mt-10">{{ $products->links() }}</div>
    </div>
@endsection
