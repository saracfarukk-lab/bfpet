@php
    $messages = config('kosar.storefront.announcements', []);
    $fallback = config('kosar.storefront.announcement');
    $fallbackUrl = config('kosar.storefront.announcement_url', '/');

    if ($messages === [] && filled($fallback)) {
        $messages = [['text' => $fallback, 'button' => null, 'url' => $fallbackUrl]];
    }
@endphp
@if ($messages !== [])
    <div class="site-announcement-bar" data-announcement>
        <div class="sf-wrap flex h-[40px] items-center justify-center gap-3 lg:h-[50px]">
            @if (count($messages) > 1)
                <button type="button" class="site-announcement-nav" data-announcement-prev aria-label="Önceki duyuru">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
                </button>
            @endif

            <div class="min-w-0 flex-1 text-center lg:max-w-4xl">
                @foreach ($messages as $message)
                    <div
                        data-announcement-item
                        class="flex items-center justify-center gap-2 text-xs tracking-wide text-white lg:gap-3 lg:text-sm"
                        @if (! $loop->first) hidden @endif
                    >
                        <span class="truncate">{{ $message['text'] }}</span>
                        @if (! empty($message['button']) && ! empty($message['url']))
                            <a href="{{ $message['url'] }}" class="inline-flex shrink-0 items-center gap-1 font-medium text-white underline underline-offset-2">
                                {{ $message['button'] }}
                                <span aria-hidden="true">→</span>
                            </a>
                        @endif
                    </div>
                @endforeach
            </div>

            @if (count($messages) > 1)
                <button type="button" class="site-announcement-nav" data-announcement-next aria-label="Sonraki duyuru">
                    <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
                </button>
            @endif
        </div>
    </div>
@endif
