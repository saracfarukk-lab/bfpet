@extends('site.layouts.app')

@section('content')
    <div class="sf-wrap py-8 lg:py-10">
        <h1 class="text-3xl font-medium text-gray-950">{{ $heading ?? 'Blog' }}</h1>

        <div class="blog-layout">
            <div class="blog-primary min-w-0">
                <div class="blog-posts">
                    @forelse ($posts as $post)
                        <article class="blog-post">
                            <div class="blog-post-content">
                                <h2 class="blog-post-title">
                                    <a href="{{ $post->url() }}">{{ $post->title }}</a>
                                </h2>

                                <div class="blog-post-meta">
                                    @if ($post->published_at)
                                        <span class="blog-post-meta-item">
                                            <a href="{{ $post->url() }}">{{ $post->published_at->locale('tr')->translatedFormat('j F Y') }}</a>
                                        </span>
                                    @endif
                                    @if ($post->categories->isNotEmpty())
                                        <span class="blog-post-meta-item">
                                            @foreach ($post->categories as $category)
                                                <a href="{{ $category->url() }}">{{ $category->name }}</a>@if (! $loop->last), @endif
                                            @endforeach
                                        </span>
                                    @endif
                                    @if ($post->tags->isNotEmpty())
                                        <span class="blog-post-meta-item blog-post-tags">
                                            {{ $post->tags->take(5)->pluck('name')->implode(', ') }}
                                        </span>
                                    @endif
                                </div>

                                @if (filled($post->excerpt))
                                    <div class="blog-post-excerpt">
                                        <p>{{ $post->excerpt }}</p>
                                    </div>
                                @endif
                            </div>
                        </article>
                    @empty
                        <p class="text-gray-500">Henüz yayınlanmış yazı yok.</p>
                    @endforelse
                </div>

                <div class="mt-10">
                    @include('site.partials.pagination', ['paginator' => $posts, 'base' => $paginationBase])
                </div>
            </div>

            @include('site.partials.blog-sidebar', [
                'recentPosts' => $recentPosts ?? collect(),
                'newsPosts' => $newsPosts ?? collect(),
            ])
        </div>
    </div>
@endsection
