@php
    $joinchat = config('kosar.storefront.joinchat', []);
    $waUrl = \App\Support\Storefront\WhatsApp::url($joinchat['message_send'] ?? config('kosar.storefront.whatsapp_greeting'));
@endphp
@if ($waUrl)
    <div class="joinchat joinchat--left"
         data-joinchat
         data-delay="{{ (int) ($joinchat['button_delay'] ?? 3) }}"
         data-message-views="{{ (int) ($joinchat['message_views'] ?? 2) }}"
         hidden>
        <button type="button" class="joinchat__button" data-joinchat-toggle aria-label="WhatsApp'tan Yaz" aria-expanded="false">
            <svg class="joinchat__button-icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                <path d="M20 3.5A10.5 10.5 0 0 0 3.2 17.6L2 22l4.5-1.2A10.5 10.5 0 1 0 20 3.5Zm-8 17a8.7 8.7 0 0 1-4.4-1.2l-.3-.2-2.6.7.7-2.5-.2-.3A8.7 8.7 0 1 1 12 20.5Zm4.8-6.5c-.3-.1-1.6-.8-1.8-.9s-.4-.1-.6.1-.7.9-.8 1-.3.2-.6.1a7.1 7.1 0 0 1-2.1-1.3 7.8 7.8 0 0 1-1.4-1.8c-.2-.3 0-.4.1-.6l.4-.5.3-.4c.1-.2 0-.3 0-.5l-.8-2c-.2-.5-.4-.4-.6-.4h-.5c-.2 0-.5.1-.7.3s-1 1-1 2.4 1 2.8 1.2 3 .8 1.8 3.1 2.9a10.5 10.5 0 0 0 2.4.9c.6.1 1.3.1 1.8.1.6 0 1.8-.2 2-.8s.9-1.4 1-1.5-.1-.3-.4-.4Z"/>
            </svg>
        </button>

        <div class="joinchat__chatbox" data-joinchat-box hidden role="dialog" aria-labelledby="joinchat-label" aria-modal="true">
            <div class="joinchat__header">
                <p id="joinchat-label" class="joinchat__brand">WhatsApp</p>
                <button type="button" class="joinchat__close" data-joinchat-close aria-label="Kapat">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M6 6l12 12M18 6L6 18"/>
                    </svg>
                </button>
            </div>
            <div class="joinchat__scroll">
                <div class="joinchat__bubble">{!! nl2br(e($joinchat['bubble'] ?? '')) !!}</div>
                <a href="{{ $waUrl }}" class="joinchat__open" target="_blank" rel="noopener noreferrer">
                    <span class="joinchat__open__text">{{ $joinchat['cta'] ?? 'Sohbete Başla' }}</span>
                    <svg class="joinchat__open__icon" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                        <path d="M20 3.5A10.5 10.5 0 0 0 3.2 17.6L2 22l4.5-1.2A10.5 10.5 0 1 0 20 3.5Zm-8 17a8.7 8.7 0 0 1-4.4-1.2l-.3-.2-2.6.7.7-2.5-.2-.3A8.7 8.7 0 1 1 12 20.5Z"/>
                    </svg>
                </a>
            </div>
        </div>
    </div>
@endif
