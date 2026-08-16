@extends('admin.layouts.app')

@section('title', 'Ortak Panel')

@section('content')
    <x-admin.page-intro title="Ortak Panel" :meta="'Gönderim kuyruğu · '.number_format($dispatches->total(), 0, ',', '.').' kayıt'" />

    @if (! $live)
        <p class="mb-5 rounded-lg border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            Canlı Ortak Panel gönderimi kapalı. Kayıtlar dry-run olarak işaretlenir; panel.kosarvantilator.com adresine istek atılmaz.
        </p>
    @endif

    <div class="admin-status-chips mb-5">
        <a href="{{ route('admin.common-panel.index', request()->except('status', 'page')) }}"
           @class(['admin-status-chip', 'is-active' => ! request()->filled('status')])>
            Tümü
        </a>
        @foreach ($statuses as $status)
            <a href="{{ route('admin.common-panel.index', array_merge(request()->except('page'), ['status' => $status->value])) }}"
               @class(['admin-status-chip', 'is-active' => request('status') === $status->value])>
                {{ $status->label() }}
            </a>
        @endforeach
    </div>

    <div class="admin-toolbar">
        <form method="GET" class="kg-card admin-toolbar__filters">
            @if (request('status'))
                <input type="hidden" name="status" value="{{ request('status') }}">
            @endif
            <div class="min-w-56 flex-1">
                <label class="kg-label text-xs">Ara</label>
                <input type="search" name="q" value="{{ request('q') }}" class="kg-field" placeholder="Sipariş no veya panel ID">
            </div>
            <button type="submit" class="kg-btn-secondary">Filtrele</button>
            @if (request()->filled('q') || request()->filled('status'))
                <a href="{{ route('admin.common-panel.index') }}" class="pb-2 text-sm text-ink-500 hover:underline">Temizle</a>
            @endif
        </form>
    </div>

    <x-admin.list-card title="Gönderimler" :meta="$dispatches->firstItem() ? $dispatches->firstItem().'–'.$dispatches->lastItem().' / '.number_format($dispatches->total(), 0, ',', '.') : '0 kayıt'">
        <table class="kg-table kg-table-dense">
            <thead>
                <tr>
                    <th>Sipariş</th>
                    <th>Durum</th>
                    <th>Deneme</th>
                    <th>Panel ID</th>
                    <th>Son hata</th>
                    <th class="text-right">İşlem</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($dispatches as $dispatch)
                    <tr>
                        <td class="font-medium">
                            @if ($dispatch->order)
                                <a href="{{ route('admin.orders.show', $dispatch->order) }}" class="text-brand-600 hover:underline">{{ $dispatch->order->number }}</a>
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
                        <td class="tabular-nums">{{ $dispatch->attempts }}</td>
                        <td class="font-mono text-xs">{{ $dispatch->remote_id ?: '—' }}</td>
                        <td class="max-w-xs truncate text-xs text-red-700">{{ $dispatch->last_error }}</td>
                        <td class="text-right">
                            @can(\App\Support\Auth\Permissions::COMMON_PANEL_MANAGE)
                                <form method="POST" action="{{ route('admin.common-panel.retry', $dispatch) }}" class="inline">
                                    @csrf
                                    <button class="kg-btn-ghost px-2 py-1 text-xs">Tekrar gönder</button>
                                </form>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <x-admin.empty-row colspan="6" title="Gönderim kaydı yok" />
                @endforelse
            </tbody>
        </table>
    </x-admin.list-card>
    <div class="mt-4">{{ $dispatches->links() }}</div>
@endsection
