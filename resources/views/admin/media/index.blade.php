@extends('admin.layouts.app')

@section('title', 'Medya')

@section('content')
    <div class="mb-5 flex flex-wrap items-start gap-3">
        <form method="GET" class="flex flex-1 gap-2">
            <input type="search" name="q" value="{{ request('q') }}" placeholder="Dosya adı, başlık veya alt metin"
                   class="kg-field max-w-xs">
            <button type="submit" class="kg-btn-secondary">Ara</button>
        </form>

        <form method="POST" action="{{ route('admin.media.store') }}" enctype="multipart/form-data"
              class="flex items-center gap-2">
            @csrf
            <input type="file" name="files[]" multiple required
                   accept="image/jpeg,image/png,image/gif,image/webp,image/svg+xml,application/pdf"
                   class="kg-field max-w-xs file:mr-3 file:rounded file:border-0 file:bg-ink-100 file:px-3 file:py-1 file:text-sm">
            <button type="submit" class="kg-btn-primary">Yükle</button>
        </form>
    </div>

    @if ($media->isEmpty())
        <div class="kg-card p-10 text-center text-ink-500">Medya bulunamadı.</div>
    @else
        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach ($media as $item)
                <div class="kg-card overflow-hidden">
                    <div class="flex aspect-4/3 items-center justify-center bg-ink-50">
                        @if ($item->isImage())
                            <img src="{{ $item->url() }}" alt="{{ $item->alt }}" loading="lazy"
                                 class="h-full w-full object-contain">
                        @else
                            <span class="text-xs font-medium text-ink-500">{{ Str::upper(pathinfo($item->filename, PATHINFO_EXTENSION)) }}</span>
                        @endif
                    </div>

                    <form method="POST" action="{{ route('admin.media.update', $item) }}" class="space-y-3 p-4">
                        @csrf
                        @method('PUT')

                        <div>
                            <p class="truncate text-sm font-medium text-ink-900" title="{{ $item->filename }}">
                                {{ $item->filename }}
                            </p>
                            <p class="mt-0.5 text-xs text-ink-500">
                                {{ $item->humanSize() }}
                                @if ($item->width) · {{ $item->width }}×{{ $item->height }} @endif
                                @if ($item->legacy_path) · <span class="text-amber-700">WordPress</span> @endif
                            </p>
                        </div>

                        <div>
                            <label class="kg-label text-xs" for="alt-{{ $item->id }}">Alt metin</label>
                            <input id="alt-{{ $item->id }}" name="alt" type="text" maxlength="500"
                                   value="{{ $item->alt }}" class="kg-field">
                        </div>

                        <div>
                            <label class="kg-label text-xs" for="title-{{ $item->id }}">Başlık</label>
                            <input id="title-{{ $item->id }}" name="title" type="text" maxlength="255"
                                   value="{{ $item->title }}" class="kg-field">
                        </div>

                        <div class="flex items-center justify-between gap-2 pt-1">
                            <button type="submit" class="kg-btn-secondary px-3 py-1.5 text-xs">Kaydet</button>
                            <input type="text" readonly value="{{ $item->url() }}" onfocus="this.select()"
                                   class="kg-field min-w-0 flex-1 px-2 py-1 text-xs text-ink-500">
                        </div>
                    </form>

                    @unless ($item->legacy_path)
                        <form method="POST" action="{{ route('admin.media.destroy', $item) }}"
                              data-confirm="{{ $item->filename }} silinecek. Onaylıyor musunuz?"
                              class="border-t border-ink-100 px-4 py-2 text-right">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="text-xs text-red-600 hover:underline">Sil</button>
                        </form>
                    @endunless
                </div>
            @endforeach
        </div>

        <div class="mt-6">{{ $media->links() }}</div>
    @endif
@endsection
