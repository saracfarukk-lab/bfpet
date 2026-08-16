@props([
    'title' => 'Liste',
    'meta' => null,
])

<div {{ $attributes->class(['kg-card', 'overflow-hidden']) }}>
    <div class="admin-card-head mb-0 border-b border-ink-100 px-4 py-3 sm:px-5">
        <div>
            <h2 class="admin-card-title">{{ $title }}</h2>
            @if ($meta)
                <p class="mt-0.5 text-xs text-ink-500">{{ $meta }}</p>
            @endif
        </div>
        @isset($actions)
            <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
        @endisset
    </div>
    <div class="admin-table-wrap">
        {{ $slot }}
    </div>
</div>
