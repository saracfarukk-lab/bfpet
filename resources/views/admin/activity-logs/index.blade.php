@extends('admin.layouts.app')

@section('title', 'İşlem Logları')

@section('content')
    <form method="GET" class="mb-5 flex flex-wrap gap-2">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Açıklama veya kullanıcı ara"
               class="kg-field max-w-xs">

        <select name="event" class="kg-field max-w-48">
            <option value="">Tüm olaylar</option>
            @foreach ($events as $event)
                <option value="{{ $event }}" @selected(request('event') === $event)>{{ $event }}</option>
            @endforeach
        </select>

        <button type="submit" class="kg-btn-secondary">Filtrele</button>

        @if (request()->hasAny(['q', 'event']))
            <a href="{{ route('admin.activity-logs.index') }}" class="kg-btn-secondary">Temizle</a>
        @endif
    </form>

    <div class="kg-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="kg-table">
                <thead>
                    <tr>
                        <th>Tarih</th>
                        <th>Kullanıcı</th>
                        <th>Olay</th>
                        <th>Açıklama</th>
                        <th>IP</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        <tr>
                            <td class="whitespace-nowrap text-ink-500">{{ $log->created_at->format('d.m.Y H:i:s') }}</td>
                            <td class="whitespace-nowrap">{{ $log->user_name ?? '—' }}</td>
                            <td><span class="kg-badge bg-ink-100 text-ink-700">{{ $log->event }}</span></td>
                            <td class="text-ink-600">
                                {{ $log->description }}
                                @if ($log->properties)
                                    <details class="mt-1">
                                        <summary class="cursor-pointer text-xs text-ink-500">ayrıntı</summary>
                                        <pre class="mt-1 overflow-x-auto rounded bg-ink-50 p-2 text-xs">{{ json_encode($log->properties, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                    </details>
                                @endif
                            </td>
                            <td class="whitespace-nowrap text-ink-500">{{ $log->ip_address ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-8 text-center text-ink-500">Kayıt bulunamadı.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $logs->links() }}</div>
@endsection
