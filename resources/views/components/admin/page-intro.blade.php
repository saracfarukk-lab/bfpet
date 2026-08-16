@props([
    'title',
    'meta' => null,
])

<div {{ $attributes->class(['admin-page-intro', 'mb-5']) }}>
    <h2 class="text-lg font-semibold text-ink-900">{{ $title }}</h2>
    @if ($meta || ! $slot->isEmpty())
        <p class="mt-1 text-sm text-ink-500">
            @if ($meta){{ $meta }}@endif
            {{ $slot }}
        </p>
    @endif
</div>
