@props([
    'products',
    'heading' => null,
    'kicker' => null,
    'intro' => null,
    'anchor' => null,
])

@if ($products->isNotEmpty())
    <section @if ($anchor) id="{{ $anchor }}" @endif class="sf-wrap py-10 lg:py-14" data-carousel>
        <div class="mb-6 flex items-end justify-between gap-4">
            <div>
                @if ($kicker)
                    <p class="text-sm tracking-wide text-gray-500 uppercase">{{ $kicker }}</p>
                @endif
                @if ($heading)
                    <h2 class="text-2xl font-medium text-gray-950">{{ $heading }}</h2>
                @endif
                @if ($intro)
                    <p class="mt-2 max-w-2xl text-sm text-gray-600">{{ $intro }}</p>
                @endif
            </div>
            @if ($products->count() > 2)
                <div class="hidden gap-2 sm:flex">
                    <button type="button" data-carousel-prev class="flex h-10 w-10 items-center justify-center rounded-full border border-gray-200 text-gray-900 hover:bg-gray-50" aria-label="Önceki">‹</button>
                    <button type="button" data-carousel-next class="flex h-10 w-10 items-center justify-center rounded-full border border-gray-200 text-gray-900 hover:bg-gray-50" aria-label="Sonraki">›</button>
                </div>
            @endif
        </div>
        <div data-carousel-track class="flex snap-x snap-mandatory gap-5 overflow-x-auto pb-2 [scrollbar-width:none] [&::-webkit-scrollbar]:hidden">
            @foreach ($products as $product)
                <div class="w-[78%] shrink-0 snap-start sm:w-[46%] lg:w-[calc((100%-5rem)/5)]">
                    <x-storefront.product-card :product="$product" />
                </div>
            @endforeach
        </div>
    </section>
@endif
