<div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
    @foreach (config('kosar.storefront.trust') as $block)
        <div class="rounded-theme-base bg-gray-50 p-5">
            <p class="font-medium text-gray-950">{{ $block['title'] }}</p>
            <p class="mt-1 text-sm text-gray-500">{{ $block['text'] }}</p>
        </div>
    @endforeach
</div>
