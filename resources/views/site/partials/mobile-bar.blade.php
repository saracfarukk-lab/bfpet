<nav class="fixed inset-x-0 bottom-0 z-40 border-t border-gray-200 bg-white lg:hidden" aria-label="Mobil menü">
    <ul class="grid grid-cols-4 text-[11px] text-gray-600">
        <li>
            <a href="{{ config('kosar.storefront.shop_url') }}" class="flex flex-col items-center gap-1 py-2.5">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M4 12h10M4 17h7"/></svg>
                Mağaza
            </a>
        </li>
        <li>
            <button type="button" data-panel-open="search" class="flex w-full flex-col items-center gap-1 py-2.5">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3-3"/></svg>
                Ara
            </button>
        </li>
        <li>
            <a href="/hesabim/" class="flex flex-col items-center gap-1 py-2.5">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><circle cx="12" cy="8" r="3.5"/><path stroke-linecap="round" d="M5 19c1.5-3 4-4.5 7-4.5s5.5 1.5 7 4.5"/></svg>
                Hesabım
            </a>
        </li>
        <li>
            <button type="button" data-panel-open="categories" class="flex w-full flex-col items-center gap-1 py-2.5">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" d="M4 7h16M4 12h16M4 17h16"/></svg>
                Kategoriler
            </button>
        </li>
    </ul>
</nav>
