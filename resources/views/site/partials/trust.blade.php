<section class="home-trust" aria-label="Neden {{ config('kosar.site.organization_name') }}">
    <div class="home-trust-track" data-trust-track>
        @foreach (config('kosar.storefront.trust') as $block)
            <article class="home-trust-card">
                @if (! empty($block['icon']))
                    <div class="home-trust-icon">
                        <picture>
                            <source type="image/webp" srcset="{{ $block['icon'] }}">
                            <img
                                src="{{ $block['icon_fallback'] ?? $block['icon'] }}"
                                alt=""
                                width="64"
                                height="64"
                                loading="lazy"
                                decoding="async"
                            >
                        </picture>
                    </div>
                @endif
                <div class="home-trust-copy">
                    <h3 class="home-trust-title">{{ $block['title'] }}</h3>
                    <p class="home-trust-text">{{ $block['text'] }}</p>
                </div>
            </article>
        @endforeach
    </div>
</section>
