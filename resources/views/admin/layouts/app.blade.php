@php
    /** @var \App\Models\User $currentUser */
    $currentUser = auth()->user();
    $navigation = app(\App\Support\Admin\Navigation::class)->for($currentUser);
    $liveChannels = collect(app(\App\Support\Safety\LiveWriteGuard::class)->status())
        ->filter()
        ->keys()
        ->reject(fn (string $key) => $key === 'allow_live_writes');
@endphp
<!DOCTYPE html>
<html lang="tr" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Yönetim') · {{ config('app.name') }}</title>
    @if ($currentUser->hasAnyPermission([
        \App\Support\Auth\Permissions::CONTENT_MEDIA,
        \App\Support\Auth\Permissions::PRODUCTS_MANAGE,
        \App\Support\Auth\Permissions::TAXONOMY_MANAGE,
        \App\Support\Auth\Permissions::CONTENT_PAGES,
        \App\Support\Auth\Permissions::CONTENT_BLOG,
    ]))
        <script>window.kosarMediaUrl = @json(route('admin.media.index'));</script>
    @endif
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
    <script>
        window.kosarAi = {
            slug: @json(route('admin.ai.slug')),
            meta: @json(route('admin.ai.meta')),
            generate: @json(route('admin.ai.generate')),
        };
    </script>
    @php
        $adminTheme = \App\Support\ThemeSettings::published();
    @endphp
    <style id="kg-admin-theme-tokens">
        :root {
            --color-brand-600: {{ $adminTheme['brand'] }};
            --color-brand-500: {{ $adminTheme['accent'] }};
        }
    </style>
</head>
<body class="admin-body min-h-full">
    <div data-sidebar-overlay class="fixed inset-0 z-30 hidden bg-[#101044]/60 lg:hidden"></div>

    <aside data-sidebar class="admin-sidebar fixed inset-y-0 left-0 z-40 flex w-72 -translate-x-full flex-col transition-transform lg:translate-x-0">
        <div class="flex h-[4.25rem] shrink-0 items-center gap-3 border-b border-white/10 px-5">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/10 text-sm font-bold tracking-wide text-white">KG</span>
            <div class="min-w-0">
                <p class="truncate text-sm font-semibold text-white">{{ config('app.name') }}</p>
                <p class="text-xs text-white/55">Yönetim Paneli</p>
            </div>
        </div>

        <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-5" aria-label="Panel menüsü">
            @foreach ($navigation as $group => $items)
                <div>
                    <p class="admin-nav-section px-3 pb-2">{{ $group }}</p>
                    <ul class="space-y-0.5">
                        @foreach ($items as $item)
                            <li>
                                @if ($item->isReady())
                                    <a href="{{ $item->url() }}"
                                       @class([
                                           'admin-nav-link',
                                           'is-active' => $item->isActive(),
                                       ])>
                                        <span>{{ $item->label }}</span>
                                        @if ($badge = $item->badge())
                                            <span class="kg-badge bg-white/10 text-white">{{ $badge }}</span>
                                        @endif
                                    </a>
                                @else
                                    <span class="admin-nav-link opacity-50" title="Hazırlanıyor">
                                        <span>{{ $item->label }}</span>
                                        <span class="kg-badge bg-white/5 text-white/50">yakında</span>
                                    </span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>

        <div class="mt-auto space-y-1 border-t border-white/10 p-3">
            <a href="/" target="_blank" rel="noopener noreferrer" class="admin-nav-link admin-nav-link--store">
                Mağazayı aç
            </a>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="admin-nav-link w-full text-left text-red-200/90 hover:text-red-100">
                    Çıkış
                </button>
            </form>
        </div>
    </aside>

    <div class="admin-main lg:pl-72">
        <header class="admin-topbar sticky top-0 z-20 flex h-16 items-center gap-4 px-4 sm:px-6">
            <button type="button" data-sidebar-toggle aria-expanded="false" aria-label="Menüyü aç"
                    class="rounded-lg border border-ink-200 p-2 text-ink-600 hover:bg-ink-50 lg:hidden">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>

            <div class="min-w-0">
                <p class="admin-topbar-eyebrow">Koşar Grup Yönetim</p>
                <h1 class="truncate text-lg font-semibold text-ink-900">@yield('heading', View::yieldContent('title', 'Yönetim'))</h1>
            </div>

            <div class="ml-auto flex items-center gap-3">
                @if ($liveChannels->isNotEmpty())
                    <span class="kg-badge hidden bg-amber-100 text-amber-800 sm:inline-flex"
                          title="Canlı kanallar: {{ $liveChannels->implode(', ') }}">
                        Canlı: {{ $liveChannels->implode(', ') }}
                    </span>
                @else
                    <span class="kg-badge hidden bg-emerald-100 text-emerald-800 sm:inline-flex">Güvenli mod</span>
                @endif

                <a href="/" target="_blank" rel="noopener noreferrer" class="kg-btn-secondary hidden text-xs sm:inline-flex">Mağaza</a>

                <div class="relative">
                    <button type="button" data-user-menu-trigger aria-expanded="false"
                            class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-sm text-ink-700 hover:bg-ink-100">
                        <span class="flex h-8 w-8 items-center justify-center rounded-full bg-[#101044]/10 text-xs font-semibold text-[#101044]">
                            {{ Str::of($currentUser->name)->explode(' ')->take(2)->map(fn ($p) => Str::upper(Str::substr($p, 0, 1)))->implode('') }}
                        </span>
                        <span class="hidden md:inline">{{ $currentUser->name }}</span>
                    </button>

                    <div data-user-menu class="absolute right-0 z-30 mt-2 hidden w-56 rounded-lg border border-ink-200 bg-white py-1 shadow-lg">
                        <div class="border-b border-ink-100 px-4 py-3">
                            <p class="truncate text-sm font-medium text-ink-900">{{ $currentUser->name }}</p>
                            <p class="truncate text-xs text-ink-500">{{ $currentUser->email }}</p>
                            <p class="mt-1 text-xs text-ink-500">{{ $currentUser->roles->pluck('label')->implode(', ') }}</p>
                        </div>
                        <a href="{{ route('admin.profile.edit') }}" class="block px-4 py-2 text-sm text-ink-700 hover:bg-ink-50">
                            Profilim
                        </a>
                        <form method="POST" action="{{ route('admin.logout') }}">
                            @csrf
                            <button type="submit" class="w-full px-4 py-2 text-left text-sm text-ink-700 hover:bg-ink-50">
                                Çıkış yap
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="admin-content px-4 py-6 sm:px-6 lg:px-8">
            @if (session('status') || session('success'))
                <div class="mb-5 rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    {{ session('status') ?? session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">
                    <ul class="list-inside list-disc space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</body>
</html>
