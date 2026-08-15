@extends('admin.layouts.app')

@section('title', 'Ortak Panel')

@section('content')
    @if (! $live)
        <p class="mb-4 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-900">
            Canlı Ortak Panel gönderimi kapalı. Kayıtlar dry-run olarak işaretlenir; panel.kosarvantilator.com adresine istek atılmaz.
        </p>
    @endif

    <form method="GET" class="kg-card mb-5 flex flex-wrap items-end gap-3 p-4">
        <div class="min-w-56 flex-1">
            <label class="kg-label text-xs">Ara</label>
            <input type="search" name="q" value="{{ request('q') }}" class="kg-field" placeholder="Sipariş no veya panel ID">
        </div>
        <div>
            <label class="kg-label text-xs">Durum</label>
            <select name="status" class="kg-field">
                <option value="">Tümü</option>
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="kg-btn-secondary">Filtrele</button>
    </form>

    <div class="kg-card overflow-hidden">
        <table class="kg-table">
            <thead>
                <tr>
                    <th>Sipariş</th>
                    <th>Durum</th>
                    <th>Deneme</th>
                    <th>Panel ID</th>
                    <th>Son hata</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($dispatches as $dispatch)
                    <tr>
                        <td class="font-medium">
                            @if ($dispatch->order)
                                <a href="{{ route('admin.orders.show', $dispatch->order) }}" class="hover:underline">{{ $dispatch->order->number }}</a>
                            @else
                                —
                            @endif
                        </td>
                        <td>
                            <span class="kg-badge {{ $dispatch->status->badgeClasses() }}">{{ $dispatch->status->label() }}</span>
                            @if ($dispatch->was_dry_run)
                                <span class="ml-1 text-xs text-ink-500">dry-run</span>
                            @endif
                        </td>
                        <td>{{ $dispatch->attempts }}</td>
                        <td class="font-mono text-xs">{{ $dispatch->remote_id ?: '—' }}</td>
                        <td class="max-w-xs truncate text-xs text-red-700">{{ $dispatch->last_error }}</td>
                        <td class="text-right">
                            @can(\App\Support\Auth\Permissions::COMMON_PANEL_MANAGE)
                                <form method="POST" action="{{ route('admin.common-panel.retry', $dispatch) }}" class="inline">
                                    @csrf
                                    <button class="text-sm text-brand-600 hover:underline">Tekrar gönder</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-8 text-center text-ink-500">Gönderim kaydı yok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $dispatches->links() }}</div>
@endsection
