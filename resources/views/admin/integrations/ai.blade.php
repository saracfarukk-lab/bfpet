@extends('admin.layouts.app')

@section('title', 'AI / OpenAI')

@section('content')
    <div class="mb-6">
        <p class="max-w-2xl text-sm text-ink-500">
            Paneldeki slug, meta öneri ve “AI ile yaz” butonları. Anahtar yoksa OpenAI çağrıları kapalı kalır; yerel meta öneri her zaman çalışır.
        </p>
    </div>

    @if ($configured)
        <p class="mb-4 rounded-lg bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
            OpenAI yapılandırıldı (model: {{ $model }}).
        </p>
    @else
        <p class="mb-4 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900">
            Henüz API anahtarı yok — formlardaki “AI ile yaz” butonları 422 döner. “Meta öner” yerel algoritmayla çalışır.
        </p>
    @endif

    <form method="POST" action="{{ route('admin.integrations.ai.update') }}" class="kg-card max-w-xl space-y-4 p-6">
        @csrf
        @method('PUT')

        <div>
            <label class="kg-label">OpenAI API anahtarı</label>
            @if ($hasKey)
                <p class="mb-1 font-mono text-xs text-ink-500">Kayıtlı anahtar var (maskeli). Değiştirmek için yeni değer yazın.</p>
            @endif
            <input type="password" name="openai_api_key" value="" autocomplete="new-password" class="kg-field" placeholder="sk-…">
        </div>

        <div>
            <label class="kg-label">Model</label>
            <select name="openai_model" class="kg-field">
                @foreach (['gpt-4o-mini' => 'GPT-4o mini (önerilen)', 'gpt-4o' => 'GPT-4o', 'gpt-4.1-mini' => 'GPT-4.1 mini'] as $id => $label)
                    <option value="{{ $id }}" @selected($model === $id)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <label class="flex items-center gap-2 text-sm">
            <input type="checkbox" name="clear_key" value="1">
            Kayıtlı anahtarı sil (AI’yi kapat)
        </label>

        <button class="kg-btn-primary">Kaydet</button>
    </form>
@endsection
