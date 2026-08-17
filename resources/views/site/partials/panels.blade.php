<div data-panel-overlay hidden class="fixed inset-0 z-50 bg-gray-950/50"></div>

<div data-panel="menu" hidden class="fixed inset-y-0 left-0 z-50 flex w-[min(100%,20rem)] flex-col bg-white shadow-xl">
    <div class="flex items-center justify-between border-b border-gray-100 px-4 py-4">
        <p class="font-medium text-gray-900">Menü</p>
        <button type="button" data-panel-close="menu" class="rounded-lg p-2" aria-label="Kapat">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></svg>
        </button>
    </div>
    <nav class="flex-1 overflow-y-auto px-2 py-3">
        @forelse ($headerMenu as $item)
            <a href="{{ $item->resolvedUrl() }}" class="block rounded-lg px-3 py-2.5 text-sm font-medium text-gray-800 hover:bg-gray-50">{{ $item->label }}</a>
            @foreach ($item->children as $child)
                <a href="{{ $child->resolvedUrl() }}" class="block rounded-lg px-6 py-2 text-sm text-gray-700 hover:bg-gray-50">{{ $child->label }}</a>
                @foreach ($child->children as $grandchild)
                    <a href="{{ $grandchild->resolvedUrl() }}" class="block rounded-lg px-9 py-1.5 text-sm text-gray-500 hover:bg-gray-50">{{ $grandchild->label }}</a>
                @endforeach
            @endforeach
        @empty
            @foreach ($catalogTree as $category)
                <a href="{{ $category->url() }}" class="block rounded-lg px-3 py-2.5 text-sm font-medium text-gray-900 hover:bg-gray-50">{{ $category->name }}</a>
                @foreach ($category->children as $child)
                    <a href="{{ $child->url() }}" class="block rounded-lg px-6 py-2 text-sm text-gray-600 hover:bg-gray-50">{{ $child->name }}</a>
                    @foreach ($child->children as $grandchild)
                        <a href="{{ $grandchild->url() }}" class="block rounded-lg px-9 py-1.5 text-sm text-gray-500 hover:bg-gray-50">{{ $grandchild->name }}</a>
                    @endforeach
                @endforeach
            @endforeach
        @endforelse
        <a href="/blog/" class="mt-2 block rounded-lg px-3 py-2.5 text-sm text-gray-800 hover:bg-gray-50">Blog</a>
        <a href="/teklif/" class="block rounded-lg px-3 py-2.5 text-sm text-gray-800 hover:bg-gray-50">Toplu teklif</a>
    </nav>
</div>

<div data-panel="categories" hidden class="fixed inset-y-0 right-0 z-50 flex w-[min(100%,20rem)] flex-col bg-white shadow-xl">
    <div class="flex items-center justify-between border-b border-gray-100 px-4 py-4">
        <p class="font-medium text-gray-900">Tüm Kategoriler</p>
        <button type="button" data-panel-close="categories" class="rounded-lg p-2" aria-label="Kapat">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></svg>
        </button>
    </div>
    <nav class="flex-1 overflow-y-auto px-2 py-3">
        @foreach ($catalogTree as $category)
            <a href="{{ $category->url() }}" class="block rounded-lg px-3 py-2.5 text-sm font-medium text-gray-900 hover:bg-gray-50">{{ $category->name }}</a>
            @foreach ($category->children as $child)
                <a href="{{ $child->url() }}" class="block rounded-lg px-6 py-2 text-sm text-gray-600 hover:bg-gray-50">{{ $child->name }}</a>
                @foreach ($child->children as $grandchild)
                    <a href="{{ $grandchild->url() }}" class="block rounded-lg px-9 py-1.5 text-sm text-gray-500 hover:bg-gray-50">{{ $grandchild->name }}</a>
                @endforeach
            @endforeach
        @endforeach
    </nav>
</div>

<div data-panel="search" hidden class="site-search-drawer fixed inset-y-0 right-0 z-50 flex w-[min(100%,26rem)] flex-col bg-white shadow-xl">
    <div class="flex items-center justify-between border-b border-gray-100 px-5 py-4">
        <p class="text-lg font-medium text-[#101044]">Ara</p>
        <button type="button" data-panel-close="search" class="site-header-icon" aria-label="Kapat">
            <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6 6 18"/></svg>
        </button>
    </div>
    <div class="px-5 py-5">
        <form action="/ara/" method="get" class="site-search-form" autocomplete="off">
            <label class="sr-only" for="storefront-search">Ürün Ara</label>
            <span class="site-search-icon" aria-hidden="true">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3-3"/></svg>
            </span>
            <input
                id="storefront-search"
                type="search"
                name="q"
                value="{{ request('q') }}"
                placeholder="{{ config('kosar.storefront.search_placeholder') }}"
                class="site-search-input"
                autofocus
            >
            <button type="submit" class="site-search-submit">Ara</button>
        </form>
        <p class="mt-4 text-xs text-gray-500">Ürün adı, SKU veya kategori ile arayın.</p>
    </div>
</div>
