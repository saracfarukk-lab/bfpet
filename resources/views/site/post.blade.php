@extends('site.layouts.app')

@section('content')
    <article class="sf-wrap max-w-4xl py-10">
        @include('site.partials.breadcrumb', [
            'items' => [
                ['label' => 'Blog', 'url' => '/blog/'],
                ['label' => $post->title, 'url' => $post->url()],
            ],
        ])
        <h1 class="mt-6 text-3xl font-medium text-gray-950">{{ $post->title }}</h1>
        <p class="mt-3 text-sm text-gray-500">
            {{ $post->displayAuthor() }}
            @if ($post->published_at)
                · {{ $post->published_at->format('d.m.Y') }}
            @endif
            @if ($post->categories->isNotEmpty())
                · {{ $post->categories->pluck('name')->implode(', ') }}
            @endif
        </p>
        @if ($post->featuredMedia)
            <img
                src="{{ $post->featuredMedia->url() }}"
                @if ($post->featuredMedia->srcset()) srcset="{{ $post->featuredMedia->srcset() }}" sizes="(min-width: 1024px) 896px, 100vw" @endif
                alt="{{ $post->featuredMedia->alt ?: $post->title }}"
                @if ($post->featuredMedia->width) width="{{ $post->featuredMedia->width }}" @endif
                @if ($post->featuredMedia->height) height="{{ $post->featuredMedia->height }}" @endif
                fetchpriority="high"
                decoding="async"
                class="mt-6 w-full rounded-theme-lg"
            >
        @endif
        <div class="sf-prose mt-8">
            {!! \App\Services\Seo\ContentRewriter::html($post->content) !!}
        </div>
        @if (($related ?? collect())->isNotEmpty())
            <section class="mt-14">
                <h2 class="text-xl font-medium text-gray-950">İlgili yazılar</h2>
                <div class="mt-6 grid gap-6 sm:grid-cols-3">
                    @foreach ($related as $item)
                        <article>
                            <h3 class="text-base font-medium text-gray-950">
                                <a href="{{ $item->url() }}" class="hover:underline">{{ $item->title }}</a>
                            </h3>
                            <p class="mt-2 text-sm text-gray-500">{{ $item->excerpt }}</p>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
    </article>
@endsection
