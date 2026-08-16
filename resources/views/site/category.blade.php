@extends('site.layouts.app')

@section('content')
    <div class="sf-wrap py-6 lg:py-8">
        @include('site.partials.breadcrumb', [
            'items' => $crumbs->map(function ($crumb) {
                $crumb->loadMissing('seoMeta');

                return [
                    'label' => $crumb->seo()->breadcrumb_title ?: $crumb->name,
                    'url' => $crumb->url(),
                ];
            })->all(),
        ])

        {{-- Canlıda kategori H1 görsel olarak gizli (SEO için kalsın). --}}
        <h1 class="sr-only">{{ $category->displayHeading() }}</h1>

        <div class="catalog-layout mt-6">
            <aside class="catalog-sidebar hidden lg:block">
                <div class="catalog-widget">
                    <h2 class="catalog-widget-title">Ürün kategorileri</h2>
                    <ul class="catalog-category-list">
                        @foreach ($sidebarCategories as $item)
                            <li>
                                <a
                                    href="{{ $item->url() }}"
                                    @class(['is-current' => $item->id === $category->id || str_starts_with((string) $category->path, $item->path.'/')])
                                >
                                    {{ $item->name }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>

                @if ($priceMin !== null && $priceMax !== null && $priceMax > $priceMin)
                    <div class="catalog-widget">
                        <h2 class="catalog-widget-title">Filtrele</h2>
                        @include('site.partials.catalog-filters', [
                            'action' => $category->url(),
                            'idPrefix' => 'desktop-filter',
                            'children' => collect(),
                        ])
                    </div>
                @endif
            </aside>

            <div class="catalog-primary min-w-0">
                @include('site.partials.catalog-toolbar')

                <div class="catalog-grid mt-6">
                    @forelse ($products as $product)
                        <x-storefront.product-card :product="$product" />
                    @empty
                        <p class="col-span-full text-gray-500">Bu kategoride henüz ürün yok.</p>
                    @endforelse
                </div>

                <div class="mt-10">
                    @include('site.partials.pagination', ['paginator' => $products, 'base' => $paginationBase])
                </div>
            </div>
        </div>

        @if ($category->long_description)
            <div class="sf-prose catalog-seo mt-14 mx-auto max-w-4xl">
                {!! \App\Services\Seo\ContentRewriter::html($category->long_description) !!}
            </div>
        @endif

        <div class="mt-14">
            @include('site.partials.trust')
        </div>
    </div>

    <div data-panel="filters" hidden class="fixed inset-y-0 left-0 z-50 flex w-[min(100%,20rem)] flex-col bg-white shadow-xl lg:hidden">
        <div class="flex items-center justify-between border-b border-gray-100 px-4 py-4">
            <p class="font-medium text-gray-900">Ürünleri filtrele</p>
            <button type="button" data-panel-close="filters" class="rounded-lg p-2" aria-label="Kapat">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></svg>
            </button>
        </div>
        <div class="flex-1 overflow-y-auto px-4 py-4">
            <div class="mb-6">
                <p class="mb-3 text-sm font-medium text-gray-950">Ürün kategorileri</p>
                <ul class="space-y-2">
                    @foreach ($sidebarCategories as $item)
                        <li>
                            <a href="{{ $item->url() }}" @class(['block text-sm', 'font-semibold text-[#101044]' => $item->id === $category->id, 'text-gray-700' => $item->id !== $category->id])>
                                {{ $item->name }}
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
            @include('site.partials.catalog-filters', [
                'action' => $category->url(),
                'idPrefix' => 'mobile-filter',
                'children' => $children,
            ])
        </div>
    </div>
@endsection
