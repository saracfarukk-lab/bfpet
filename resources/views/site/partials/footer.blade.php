<footer class="site-footer bg-brand text-gray-300">
    @php
        $logoUrl = $logoUrl ?? null;
        $logoText = $logoText ?? config('kosar.storefront.logo_text');
        $phone = config('kosar.site.organization_phone');
        $mobile = config('kosar.site.organization_mobile');
        $email = config('kosar.site.organization_email');
        $address = config('kosar.site.organization_address');
        $legalMenu = $legalMenu ?? collect();
    @endphp
    <div class="sf-wrap grid gap-10 py-14 sm:grid-cols-2 lg:grid-cols-4">
        <div>
            @if ($logoUrl)
                <a href="/" class="inline-block rounded-theme-sm bg-white px-3 py-2">
                    <img src="{{ $logoUrl }}" alt="{{ $logoText }}" width="{{ config('kosar.storefront.logo_width') }}" height="{{ config('kosar.storefront.logo_height') }}" loading="lazy" decoding="async" class="h-12 w-auto">
                </a>
            @else
                <p class="text-lg font-semibold text-white">{{ $logoText }}</p>
            @endif
            <p class="mt-3 text-sm leading-6 text-gray-400">{{ config('kosar.storefront.footer_about') }}</p>
            <ul class="mt-5 space-y-2 text-sm">
                @if ($phone)
                    <li>Tel: <a href="tel:{{ preg_replace('/\s+/', '', (string) $phone) }}" class="hover:text-white">{{ $phone }}</a></li>
                @endif
                @if ($mobile)
                    <li>Mobil: <a href="tel:{{ preg_replace('/\D+/', '', (string) $mobile) }}" class="hover:text-white">{{ $mobile }}</a></li>
                @endif
                @if ($email)
                    <li>E-Posta: <a href="mailto:{{ $email }}" class="hover:text-white">{{ $email }}</a></li>
                @endif
                @if ($address)
                    <li class="text-gray-400">{{ $address }}</li>
                @endif
            </ul>
        </div>
        <div>
            <h2 class="text-sm font-semibold tracking-wide text-white uppercase">Site Haritası</h2>
            <ul class="mt-4 space-y-2 text-sm">
                @forelse ($footerMenu as $item)
                    <li>
                        <a href="{{ $item->resolvedUrl() }}" class="hover:text-white"
                           @if ($item->target === '_blank') target="_blank" rel="noopener noreferrer" @endif>
                            {{ $item->label }}
                        </a>
                    </li>
                @empty
                    <li><a href="/" class="hover:text-white">Anasayfa</a></li>
                    <li><a href="/sik-sorulan-sorular/" class="hover:text-white">Sıkça Sorulan Sorular</a></li>
                    <li><a href="/hakkimizda/" class="hover:text-white">Hakkımızda</a></li>
                    <li><a href="/iletisim/" class="hover:text-white">İletişim</a></li>
                @endforelse
            </ul>
        </div>
        <div>
            <h2 class="text-sm font-semibold tracking-wide text-white uppercase">Ürünlerimiz</h2>
            <ul class="mt-4 space-y-2 text-sm">
                @forelse ($catalogTree as $category)
                    <li><a href="{{ $category->url() }}" class="hover:text-white">{{ $category->name }}</a></li>
                    @foreach ($category->children as $child)
                        <li><a href="{{ $child->url() }}" class="hover:text-white">{{ $child->name }}</a></li>
                    @endforeach
                @empty
                    <li class="text-gray-500">Kategoriler yakında</li>
                @endforelse
            </ul>
        </div>
        <div>
            <h2 class="text-sm font-semibold tracking-wide text-white uppercase">Kurumsal</h2>
            <ul class="mt-4 space-y-2 text-sm">
                @foreach ($legalMenu as $item)
                    <li>
                        @if (! empty($item['cookie']))
                            <button type="button" data-cookie-settings class="hover:text-white">{{ $item['label'] }}</button>
                        @else
                            <a href="{{ $item['url'] }}" class="hover:text-white">{{ $item['label'] }}</a>
                        @endif
                    </li>
                @endforeach
            </ul>
            <form method="post" action="{{ route('newsletter.subscribe') }}" class="mt-6 space-y-2">
                @csrf
                <p class="text-sm font-medium text-white">E-posta bülteni</p>
                <div class="flex gap-2">
                    <input type="email" name="email" required placeholder="E-posta adresiniz" class="min-w-0 flex-1 rounded-lg border border-white/20 bg-white/10 px-3 py-2 text-sm text-white placeholder:text-gray-400">
                    <button type="submit" class="rounded-lg bg-white px-3 py-2 text-sm font-medium text-brand">Abone ol</button>
                </div>
            </form>
        </div>
    </div>
    <div class="border-t border-white/10">
        <div class="sf-wrap flex flex-col gap-4 py-5 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-xs text-gray-500">© {{ date('Y') }} {{ config('kosar.storefront.copyright') }}</p>
            @include('site.partials.payment-icons')
        </div>
    </div>
</footer>
