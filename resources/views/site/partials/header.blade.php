@php
    $usingCatalog = $headerMenu->isEmpty();
    $logoUrl = $logoUrl ?? null;
    $logoText = $logoText ?? config('kosar.storefront.logo_text');
@endphp
<header class="site-header">
    <div class="sf-wrap flex h-[56px] items-center gap-3 lg:h-[106px] lg:gap-6">
        <button type="button" data-panel-open="menu" class="site-header-icon site-header-menu-toggle" aria-label="Menüyü aç">
            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
        </button>

        <a href="/" class="shrink-0" title="{{ $logoText }}">
            @if ($logoUrl)
                <img
                    src="{{ $logoUrl }}"
                    alt="{{ $logoText }}"
                    width="{{ config('kosar.storefront.logo_width') }}"
                    height="{{ config('kosar.storefront.logo_height') }}"
                    decoding="async"
                    class="h-10 w-auto lg:h-14"
                >
            @else
                <span class="text-lg font-semibold tracking-tight text-[#101044] lg:text-2xl">{{ $logoText }}</span>
            @endif
        </a>

        <nav class="hidden min-w-0 flex-1 items-center justify-center gap-0.5 lg:flex" aria-label="Ana menü">
            @if ($usingCatalog)
                @foreach ($catalogTree as $category)
                    <div class="group relative">
                        <a href="{{ $category->url() }}" class="site-header-link">
                            {{ $category->name }}
                        </a>
                        @if ($category->children->isNotEmpty())
                            <div class="invisible absolute top-full left-0 z-20 min-w-56 rounded-theme-base border border-gray-100 bg-white py-2 opacity-0 shadow-lg transition group-hover:visible group-hover:opacity-100">
                                @foreach ($category->children as $child)
                                    <a href="{{ $child->url() }}" class="block px-4 py-2 text-sm font-medium text-gray-900 hover:bg-gray-50">{{ $child->name }}</a>
                                    @foreach ($child->children as $grandchild)
                                        <a href="{{ $grandchild->url() }}" class="block px-7 py-1.5 text-sm text-gray-600 hover:bg-gray-50">{{ $grandchild->name }}</a>
                                    @endforeach
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            @else
                @foreach ($headerMenu as $item)
                    <div class="group relative">
                        <a href="{{ $item->resolvedUrl() }}"
                           @if ($item->target === '_blank') target="_blank" rel="noopener noreferrer" @endif
                           @class(['site-header-link', 'text-sale!' => $item->is_highlighted])>
                            {{ $item->label }}
                        </a>
                        @if ($item->children->isNotEmpty())
                            <div class="invisible absolute top-full left-0 z-20 min-w-64 rounded-theme-base border border-gray-100 bg-white py-2 opacity-0 shadow-lg transition group-hover:visible group-hover:opacity-100">
                                @foreach ($item->children as $child)
                                    <a href="{{ $child->resolvedUrl() }}" class="block px-4 py-2 text-sm font-medium text-gray-900 hover:bg-gray-50">{{ $child->label }}</a>
                                    @foreach ($child->children as $grandchild)
                                        <a href="{{ $grandchild->resolvedUrl() }}" class="block px-7 py-1.5 text-sm text-gray-600 hover:bg-gray-50">{{ $grandchild->label }}</a>
                                    @endforeach
                                @endforeach
                            </div>
                        @endif
                    </div>
                @endforeach
            @endif
        </nav>

        <div class="ml-auto flex items-center gap-1 sm:gap-2">
            <a href="{{ route('wholesale') }}" class="site-header-link hidden whitespace-nowrap px-2 text-sm font-semibold md:inline-flex" data-wholesale-link>Toptan Alım</a>
            <button type="button" data-panel-open="search" class="site-header-icon" aria-label="Ürün Ara" title="Ürün Ara">
                <svg class="h-[22px] w-[22px] lg:h-7 lg:w-7" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3-3"/></svg>
            </button>
            <a href="/hesabim/" class="site-header-icon hidden sm:inline-flex" aria-label="Hesabım" title="Hesabım">
                <svg class="h-[22px] w-[22px] lg:h-7 lg:w-7" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.5"/><path stroke-linecap="round" d="M5 19c1.5-3 4-4.5 7-4.5s5.5 1.5 7 4.5"/></svg>
            </a>
            <a href="/sepet/" class="site-header-icon relative" aria-label="Sepet" title="Sepet">
                <svg class="h-[22px] w-[22px] lg:h-7 lg:w-7" fill="none" stroke="currentColor" stroke-width="1.7" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 8h12l-1 11H7L6 8Z"/><path stroke-linecap="round" d="M9 8V7a3 3 0 0 1 6 0v1"/></svg>
                @if (($cartCount ?? 0) > 0)
                    <span class="absolute top-0.5 right-0.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-[#101044] px-1 text-[10px] font-semibold text-white">{{ $cartCount }}</span>
                @endif
            </a>
        </div>
    </div>
</header>
