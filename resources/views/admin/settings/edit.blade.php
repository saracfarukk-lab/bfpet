@extends('admin.layouts.app')

@section('title', 'Ayarlar')

@section('content')
    <div class="admin-toolbar mb-6">
        <div>
            <p class="admin-page-intro mb-0">
                Vitrin metinleri, logo ve kargo etiketini buradan yönetin. PayTR, pazaryeri ve Ortak Panel canlı anahtarları yalnızca sunucu ortam dosyasındadır.
            </p>
            @if ($previewActive ?? false)
                <p class="mt-2 text-sm text-amber-800">Önizleme modu açık — kaydedilmemiş draft değerler vitrinde cookie/session ile görünür.</p>
            @endif
        </div>
        <div class="admin-toolbar__actions">
            <a href="/" target="_blank" rel="noopener noreferrer" class="kg-btn-secondary text-xs">Vitrini aç</a>
            @if ($previewActive ?? false)
                <form method="POST" action="{{ route('admin.preview.stop') }}">
                    @csrf
                    <button class="kg-btn-secondary text-xs">Önizlemeyi kapat</button>
                </form>
            @endif
        </div>
    </div>

    <div class="admin-status-chips mb-6" data-settings-tabs>
        @foreach ($sections as $title => $fields)
            <button type="button"
                    class="admin-status-chip {{ $loop->first ? 'is-active' : '' }}"
                    data-settings-tab="{{ Str::slug($title) }}">
                {{ $title }}
            </button>
        @endforeach
    </div>

    <form method="POST" action="{{ route('admin.settings.update') }}" class="space-y-6">
        @csrf
        @method('PUT')

        @foreach ($sections as $title => $fields)
            <section class="kg-card space-y-4 p-6" data-settings-panel="{{ Str::slug($title) }}" @if (! $loop->first) hidden @endif>
                <h2 class="text-base font-semibold text-ink-900">{{ $title }}</h2>
                <div class="grid gap-4 lg:grid-cols-2">
                    @foreach ($fields as $field)
                        @php
                            $name = $field['group'].'.'.$field['key'];
                            $input = $field['group'].'['.$field['key'].']';
                        @endphp
                        <div @class(['lg:col-span-2' => in_array($field['type'], ['textarea', 'image'], true)])>
                            @if ($field['type'] === 'checkbox')
                                <input type="hidden" name="{{ $input }}" value="0">
                                <label class="flex items-center gap-2 text-sm">
                                    <input type="checkbox" name="{{ $input }}" value="1" @checked(old($name, $values[$name] ?? false))>
                                    {{ $field['label'] }}
                                </label>
                                @if (! empty($field['help']))
                                    <p class="mt-1 text-xs text-ink-500">{{ $field['help'] }}</p>
                                @endif
                            @elseif ($field['type'] === 'image')
                                <x-admin.media-picker
                                    :name="$input"
                                    :label="$field['label']"
                                    value-mode="url"
                                    :selected-url="old($name, $values[$name] ?? null)"
                                    :help="$field['help'] ?? null"
                                />
                            @else
                                <label class="kg-label">{{ $field['label'] }}</label>
                                @if ($field['type'] === 'textarea')
                                    <textarea name="{{ $input }}" rows="3" class="kg-field h-24">{{ old($name, $values[$name] ?? '') }}</textarea>
                                @else
                                    <input name="{{ $input }}" type="{{ $field['type'] === 'number' ? 'number' : 'text' }}"
                                           @if ($field['type'] === 'number') step="0.01" min="0" @endif
                                           value="{{ old($name, $values[$name] ?? '') }}" class="kg-field">
                                @endif
                                @if (! empty($field['help']))
                                    <p class="mt-1 text-xs text-ink-500">{{ $field['help'] }}</p>
                                @endif
                            @endif
                            @error($name)<p class="kg-error">{{ $message }}</p>@enderror
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach

        <div class="flex flex-wrap items-center gap-3">
            <button class="kg-btn-primary">Kaydet</button>
            <button type="submit" formaction="{{ route('admin.preview.start') }}" formmethod="post" class="kg-btn-secondary">
                Önizle (kaydetmeden)
            </button>
            <p class="text-xs text-ink-500">Canlı ödeme / pazaryeri bayrakları bu ekrandan değişmez.</p>
        </div>
    </form>

    <section class="kg-card mt-6 max-w-xl space-y-3 p-5">
        <h2 class="text-base font-semibold text-ink-900">SMTP test</h2>
        <p class="text-sm text-ink-500">Mevcut mail ayarlarıyla kısa bir test mesajı gönderir.</p>
        <form method="POST" action="{{ route('admin.settings.smtp-test') }}" class="flex flex-wrap items-end gap-3">
            @csrf
            <div class="min-w-56 flex-1">
                <label class="kg-label">Test e-postası</label>
                <input type="email" name="test_email" value="{{ old('test_email', auth()->user()?->email) }}" class="kg-field" required>
                @error('test_email')<p class="kg-error">{{ $message }}</p>@enderror
            </div>
            <button class="kg-btn-secondary">Gönder</button>
        </form>
    </section>
@endsection
