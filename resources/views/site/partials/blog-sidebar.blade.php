<aside class="blog-sidebar" aria-label="Blog kenar çubuğu">
    <div class="blog-sidebar-inner">
        <div class="blog-widget">
            <form method="get" action="/ara/" class="blog-search" role="search">
                <label for="blog-search-input" class="blog-widget-title">Ara</label>
                <div class="blog-search-row">
                    <input
                        id="blog-search-input"
                        type="search"
                        name="q"
                        class="sf-field"
                        placeholder=""
                        required
                    >
                    <button type="submit" class="sf-btn-primary shrink-0 px-4">Ara</button>
                </div>
            </form>
        </div>

        <div class="blog-widget">
            <h2 class="blog-widget-title">Son Yazılar</h2>
            <ul class="blog-recent-list">
                @forelse ($recentPosts as $item)
                    <li>
                        <a href="{{ $item->url() }}">{{ $item->title }}</a>
                    </li>
                @empty
                    <li class="text-sm text-gray-500">Yazı yok</li>
                @endforelse
            </ul>
        </div>

        <div class="blog-widget">
            <h2 class="blog-widget-title">Son yorumlar</h2>
            <p class="text-sm text-gray-500">Görüntülenecek bir yorum yok.</p>
        </div>

        @if ($newsPosts->isNotEmpty())
            <div class="blog-widget">
                <h2 class="blog-widget-title">Haberler</h2>
                <div class="blog-news-list">
                    @foreach ($newsPosts as $item)
                        <article class="blog-news-item @if (! $item->featuredMedia) blog-news-item--text @endif">
                            @if ($item->featuredMedia)
                                <a href="{{ $item->url() }}" class="blog-news-thumb">
                                    <img
                                        src="{{ $item->featuredMedia->displayUrl(['thumbnail', 'medium']) }}"
                                        alt="{{ $item->featuredMedia->alt ?: $item->title }}"
                                        width="100"
                                        height="100"
                                        loading="lazy"
                                        decoding="async"
                                    >
                                </a>
                            @endif
                            <div class="blog-news-body">
                                <h3 class="blog-news-title">
                                    <a href="{{ $item->url() }}">{{ $item->title }}</a>
                                </h3>
                                @if ($item->published_at)
                                    <p class="blog-news-date">{{ $item->published_at->locale('tr')->translatedFormat('j F Y') }}</p>
                                @endif
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</aside>
