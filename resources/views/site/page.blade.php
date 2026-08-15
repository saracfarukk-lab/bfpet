@extends('site.layouts.app')

@section('content')
    <article class="sf-wrap max-w-4xl py-10">
        <h1 class="text-3xl font-medium text-gray-950">{{ $page->title }}</h1>
        @if ($page->featuredMedia)
            <img
                src="{{ $page->featuredMedia->url() }}"
                @if ($page->featuredMedia->srcset()) srcset="{{ $page->featuredMedia->srcset() }}" sizes="(min-width: 1024px) 896px, 100vw" @endif
                alt="{{ $page->featuredMedia->alt ?: $page->title }}"
                @if ($page->featuredMedia->width) width="{{ $page->featuredMedia->width }}" @endif
                @if ($page->featuredMedia->height) height="{{ $page->featuredMedia->height }}" @endif
                fetchpriority="high"
                decoding="async"
                class="mt-6 w-full rounded-theme-lg"
            >
        @endif
        <div class="sf-prose mt-8">
            {!! \App\Services\Seo\ContentRewriter::html($page->content) !!}
        </div>
        @if (config('kosar.contact.enabled') && $page->slug === config('kosar.contact.page_slug'))
            @include('site.partials.contact-form')
        @endif
    </article>
@endsection
