@extends('site.layouts.app')

@section('content')
    <article class="sf-wrap py-10 lg:py-14">
        <a href="{{ route('project-references.index') }}" class="text-sm text-gray-500 hover:underline">← Referanslar</a>

        <header class="mt-4 max-w-3xl">
            <h1 class="text-2xl font-semibold tracking-tight text-gray-900 lg:text-3xl">{{ $item->title }}</h1>
            @if ($item->client || $item->location)
                <p class="mt-2 text-sm text-gray-500">{{ collect([$item->client, $item->location])->filter()->implode(' · ') }}</p>
            @endif
            @if ($item->summary)
                <p class="mt-4 text-base text-gray-700">{{ $item->summary }}</p>
            @endif
        </header>

        @if ($item->cover_url)
            <div class="mt-8 overflow-hidden rounded-theme-lg">
                <img src="{{ $item->cover_url }}" alt="" class="w-full object-cover">
            </div>
        @endif

        @if ($item->body)
            <div class="prose prose-gray mt-8 max-w-3xl">
                {!! nl2br(e($item->body)) !!}
            </div>
        @endif
    </article>
@endsection
