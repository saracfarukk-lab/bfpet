@extends('site.layouts.app')

@section('content')
    <div class="sf-wrap py-10 lg:py-14">
        <header class="mb-8 max-w-2xl">
            <h1 class="text-2xl font-semibold tracking-tight text-gray-900 lg:text-3xl">Referans projeler</h1>
            <p class="mt-2 text-sm text-gray-600">Tamamlanan uygulamalardan seçilmiş örnekler.</p>
        </header>

        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($items as $item)
                <a href="{{ route('project-references.show', $item->slug) }}" class="group block">
                    <div class="aspect-[4/3] overflow-hidden rounded-theme-base bg-gray-50">
                        @if ($item->cover_url)
                            <img src="{{ $item->cover_url }}" alt="" class="h-full w-full object-cover transition duration-300 group-hover:scale-[1.02]">
                        @endif
                    </div>
                    <h2 class="mt-3 text-base font-semibold text-gray-900 group-hover:underline">{{ $item->title }}</h2>
                    @if ($item->client || $item->location)
                        <p class="mt-1 text-xs text-gray-500">{{ collect([$item->client, $item->location])->filter()->implode(' · ') }}</p>
                    @endif
                    @if ($item->summary)
                        <p class="mt-2 line-clamp-2 text-sm text-gray-600">{{ $item->summary }}</p>
                    @endif
                </a>
            @empty
                <p class="col-span-full text-sm text-gray-500">Henüz yayınlanmış referans yok.</p>
            @endforelse
        </div>

        <div class="mt-8">{{ $items->links() }}</div>
    </div>
@endsection
