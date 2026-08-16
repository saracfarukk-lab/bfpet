@extends('admin.layouts.app')

@section('title', 'İşlem Logları')

@section('content')
    <x-admin.page-intro title="İşlem logları" :meta="'Denetim izi · '.number_format($logs->total(), 0, ',', '.').' kayıt'" />

    <div class="admin-toolbar">
        <form method="GET" class="kg-card admin-toolbar__filters">
            <div class="min-w-56 flex-1">
                <label class="kg-label text-xs">Ara</label>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Açıklama veya kullanıcı ara" class="kg-field">
            </div>
            <div>
                <label class="kg-label text-xs">Olay</label>
                <select name="event" class="kg-field max-w-48">
                    <option value="">Tüm olaylar</option>
                    @foreach ($events as $event)
                        <option value="{{ $event }}" @selected(request('event') === $event)>{{ $event }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="kg-btn-secondary">Filtrele</button>
            @if (request()->hasAny(['q', 'event']))
                <a href="{{ route('admin.activity-logs.index') }}" class="pb-2 text-sm text-ink-500 hover:underline">Temizle</a>
            @endif
        </form>
    </div>

    <x-admin.list-card title="Liste" :meta="$logs->firstItem() ? $logs->firstItem().'–'.$logs->lastItem().' / '.number_format($logs->total(), 0, ',', '.') : '0 kayıt'">
        <table class="kg-table kg-table-dense">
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
                    <x-admin.empty-row colspan="5" title="Kayıt bulunamadı" description="Filtreleri temizleyip yeniden deneyin." />
                @endforelse
            </tbody>
        </table>
    </x-admin.list-card>

    <div class="mt-4">{{ $logs->links() }}</div>
@endsection
