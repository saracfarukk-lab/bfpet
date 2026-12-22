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
    <title>@yield('title', 'Yönetim') · {{ config('kosar.site.organization_name') }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Manrope:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @if ($currentUser->hasAnyPermission([
        \App\Support\Auth\Permissions::CONTENT_MEDIA,
        \App\Support\Auth\Permissions::PRODUCTS_MANAGE,
        \App\Support\Auth\Permissions::TAXONOMY_MANAGE,
        \App\Support\Auth\Permissions::CONTENT_PAGES,
        \App\Support\Auth\Permissions::CONTENT_BLOG,
        \App\Support\Auth\Permissions::SETTINGS_MANAGE,
    ]))
        <script>
            window.kosarMediaUrl = @json(route('admin.media.index'));
            @if ($currentUser->hasAnyPermission([
                \App\Support\Auth\Permissions::CONTENT_MEDIA,
                \App\Support\Auth\Permissions::SETTINGS_MANAGE,
            ]))
                window.kosarMediaUploadUrl = @json(route('admin.media.store'));
            @endif
        </script>
    @endif
    @vite(['resources/css/admin.css', 'resources/js/admin.js'])
    <script>
        window.kosarAi = {
            slug: @json(route('admin.ai.slug')),
            meta: @json(route('admin.ai.meta')),
            generate: @json(route('admin.ai.generate')),
        };
        window.kosarAdminSearchUrl = @json(route('admin.search'));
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

    <aside data-sidebar class="admin-sidebar fixed inset-y-0 left-0 z-40 flex -translate-x-full flex-col transition-transform lg:translate-x-0">
        <div class="admin-sidebar__brand">
            <span class="admin-sidebar__mark" aria-hidden="true">KG</span>
            <div class="min-w-0">
                <p class="admin-sidebar__title truncate">{{ config('kosar.site.organization_name') }}</p>
                <p class="admin-sidebar__subtitle">Yönetim</p>
            </div>
        </div>

        <nav class="admin-sidebar__nav" aria-label="Panel menüsü" data-admin-nav>
            @foreach ($navigation as $group => $items)
                @php
                    $groupId = \Illuminate\Support\Str::slug($group, '-');
                    $hasActive = collect($items)->contains(fn ($item) => $item->isReady() && $item->isActive());
                    $groupBadge = collect($items)->sum(fn ($item) => $item->badge() ?? 0);
                @endphp
                <div
                    class="admin-nav-group{{ $hasActive ? ' is-active-group' : '' }}"
                    data-nav-group
                    data-nav-group-id="{{ $groupId }}"
                    data-nav-force-open="{{ $hasActive ? '1' : '0' }}"
                >
                    <button
                        type="button"
                        class="admin-nav-group__toggle"
                        data-nav-group-toggle
                        aria-expanded="true"
                        aria-controls="nav-group-{{ $groupId }}"
                    >
                        <span class="admin-nav-group__label">{{ $group }}</span>
                        <span class="admin-nav-group__meta">
                            @if ($groupBadge > 0)
                                <span class="kg-badge shrink-0 bg-white/10 text-white">{{ $groupBadge > 99 ? '99+' : $groupBadge }}</span>
                            @endif
                            <svg class="admin-nav-group__chevron" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/>
                            </svg>
                        </span>
                    </button>
                    <ul id="nav-group-{{ $groupId }}" class="admin-nav-group__list space-y-0.5" data-nav-group-list>
                        @foreach ($items as $item)
                            <li>
                                @if ($item->isReady())
                                    <a href="{{ $item->url() }}"
                                       @class([
                                           'admin-nav-link',
                                           'is-active' => $item->isActive(),
                                       ])>
                                        <span class="truncate">{{ $item->label }}</span>
                                        @if ($badge = $item->badge())
                                            <span class="kg-badge shrink-0 bg-white/10 text-white">{{ $badge }}</span>
                                        @endif
                                    </a>
                                @else
                                    <span class="admin-nav-link opacity-45" title="Hazırlanıyor">
                                        <span class="truncate">{{ $item->label }}</span>
                                        <span class="kg-badge shrink-0 bg-white/5 text-white/45">yakında</span>
                                    </span>
                                @endif
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endforeach
        </nav>

        <div class="admin-sidebar__foot">
            <a href="/" target="_blank" rel="noopener noreferrer" class="admin-nav-link admin-nav-link--store">
                Mağazayı aç
            </a>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="admin-nav-link admin-nav-link--danger w-full text-left">
                    Çıkış
                </button>
            </form>
        </div>
    </aside>

    <div class="admin-main">
        <header class="admin-topbar sticky top-0 z-20">
            <button type="button" data-sidebar-toggle aria-expanded="false" aria-label="Menüyü aç"
                    class="admin-topbar__menu-btn">
                <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>

            <div class="min-w-0">
                <p class="admin-topbar-eyebrow">{{ config('kosar.site.organization_name') }}</p>
                <h1 class="admin-topbar__title truncate">@yield('heading', View::yieldContent('title', 'Yönetim'))</h1>
            </div>

            <div class="admin-topbar__actions">
                <button type="button" data-admin-search-open class="admin-search-trigger" aria-label="Panelde ara (Ctrl+K)" title="Ara (Ctrl+K)">
                    <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M11 18a7 7 0 1 1 0-14 7 7 0 0 1 0 14Z"/>
                    </svg>
                    <span class="hidden sm:inline">Ara</span>
                    <kbd class="admin-search-trigger__kbd hidden md:inline">Ctrl K</kbd>
                </button>
                <button type="button" data-shortcuts-open class="admin-search-trigger" aria-label="Klavye kısayolları (?)" title="Kısayollar (?)">
                    <span class="text-sm font-semibold" aria-hidden="true">?</span>
                </button>

                @if ($liveChannels->isNotEmpty())
                    <span class="kg-badge hidden bg-amber-100 text-amber-900 sm:inline-flex"
                          title="Canlı kanallar: {{ $liveChannels->implode(', ') }}">
                        Canlı · {{ $liveChannels->implode(', ') }}
                    </span>
                @else
                    <span class="kg-badge hidden bg-emerald-100 text-emerald-900 sm:inline-flex">Güvenli mod</span>
                @endif

                <a href="/" target="_blank" rel="noopener noreferrer" class="kg-btn-secondary hidden text-xs sm:inline-flex">Mağaza</a>

                <div class="relative">
                    <button type="button" data-user-menu-trigger aria-expanded="false" class="admin-user-chip">
                        <span class="admin-user-chip__avatar">
                            {{ Str::of($currentUser->name)->explode(' ')->take(2)->map(fn ($p) => Str::upper(Str::substr($p, 0, 1)))->implode('') }}
                        </span>
                        <span class="hidden max-w-[9rem] truncate md:inline">{{ $currentUser->name }}</span>
                    </button>

                    <div data-user-menu class="admin-dropdown hidden">
                        <div class="admin-dropdown__head">
                            <p class="truncate text-sm font-semibold text-ink-900">{{ $currentUser->name }}</p>
                            <p class="truncate text-xs text-ink-500">{{ $currentUser->email }}</p>
                            <p class="mt-1 text-xs text-ink-500">{{ $currentUser->roles->pluck('label')->implode(', ') }}</p>
                        </div>
                        <a href="{{ route('admin.profile.edit') }}" class="admin-dropdown__item">
                            Profilim
                        </a>
                        <form method="POST" action="{{ route('admin.logout') }}">
                            @csrf
                            <button type="submit" class="admin-dropdown__item">
                                Çıkış yap
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </header>

        <main class="admin-content">
            @if (session('status') || session('success'))
                <div class="admin-flash admin-flash--ok sr-only" data-toast-source="ok" role="status">
                    {{ session('status') ?? session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="admin-flash admin-flash--err sr-only" data-toast-source="err" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="admin-flash admin-flash--err" role="alert">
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

    <div class="admin-toast-host" data-toast-host aria-live="polite" aria-relevant="additions"></div>

    <dialog data-admin-search class="admin-search-dialog" aria-label="Panel araması">
        <div class="admin-search-dialog__panel">
            <div class="admin-search-dialog__bar">
                <svg class="h-5 w-5 shrink-0 text-ink-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35M11 18a7 7 0 1 1 0-14 7 7 0 0 1 0 14Z"/>
                </svg>
                <input type="search" data-admin-search-input class="admin-search-dialog__input" placeholder="Ürün, sipariş, müşteri, sayfa…" autocomplete="off" spellcheck="false">
                <kbd class="admin-search-dialog__esc">Esc</kbd>
            </div>
            <div data-admin-search-results class="admin-search-dialog__results" role="listbox" aria-label="Sonuçlar">
                <p class="admin-search-dialog__hint">En az 2 karakter yazın. Ctrl+K ile açılır.</p>
            </div>
        </div>
    </dialog>

    <dialog data-shortcuts-dialog class="admin-search-dialog" aria-label="Klavye kısayolları">
        <div class="admin-search-dialog__panel admin-shortcuts-panel">
            <div class="admin-card-head px-4 pt-4">
                <h2 class="admin-card-title">Klavye kısayolları</h2>
                <form method="dialog">
                    <button class="kg-btn-secondary text-xs">Kapat</button>
                </form>
            </div>
            <ul class="admin-shortcuts-list">
                <li><kbd>Ctrl</kbd><kbd>K</kbd><span>Global arama</span></li>
                <li><kbd>?</kbd><span>Bu yardım</span></li>
                <li><kbd>Esc</kbd><span>Dialog / menü kapat</span></li>
            </ul>
        </div>
    </dialog>
</body>
</html>
