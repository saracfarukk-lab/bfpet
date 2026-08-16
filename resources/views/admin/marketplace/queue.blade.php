@extends('admin.layouts.app')

@section('title', 'Pazaryeri kuyruğu')

@section('content')
    @include('admin.marketplace._nav')

    <section class="kg-card mb-5 p-5">
        <div class="admin-card-head">
            <div>
                <h2 class="admin-card-title">Sync kuyruğu</h2>
                <p class="mt-1 text-sm text-ink-500">
                    Hata ve sonuç bekleyen kayıtlar. «Kuyruğu çöz» artisan
                    <code class="text-xs">kosar:resolve-marketplace-jobs</code> ile aynı motoru kullanır.
                </p>
            </div>
            @can(\App\Support\Auth\Permissions::MARKETPLACE_MANAGE)
                <form method="POST" action="{{ route('admin.marketplace.queue.resolve') }}" class="admin-toolbar__actions">
                    @csrf
                    <input type="hidden" name="limit" value="50">
                    <button class="kg-btn-primary" @disabled(($health['awaiting'] ?? 0) === 0)>
                        Kuyruğu çöz ({{ $health['awaiting'] ?? 0 }})
                    </button>
                </form>
            @endcan
        </div>

        <div class="mt-4 grid gap-3 sm:grid-cols-3">
            <div class="admin-signal-row rounded-lg border border-ink-100 bg-ink-50/60 px-3 py-2">
                <dt>Hata</dt>
                <dd class="tabular-nums">{{ $health['error'] ?? 0 }}</dd>
            </div>
            <div class="admin-signal-row rounded-lg border border-ink-100 bg-ink-50/60 px-3 py-2">
                <dt>Bekleyen</dt>
                <dd class="tabular-nums">{{ $health['pending'] ?? 0 }}</dd>
            </div>
            <div class="admin-signal-row rounded-lg border border-ink-100 bg-ink-50/60 px-3 py-2">
                <dt>Çözülebilir</dt>
                <dd class="tabular-nums">{{ $health['awaiting'] ?? 0 }}</dd>
            </div>
        </div>
    </section>

    <form method="GET" class="admin-toolbar mb-4">
        <div class="kg-card admin-toolbar__filters">
            <div>
                <label class="kg-label text-xs" for="mp-queue-channel">Pazaryeri</label>
                <select id="mp-queue-channel" name="marketplace" class="kg-field">
                    <option value="">Tümü</option>
                    @foreach ($marketplaces as $marketplace)
                        <option value="{{ $marketplace->value }}" @selected(request('marketplace') === $marketplace->value)>{{ $marketplace->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="kg-label text-xs" for="mp-queue-status">Durum</label>
                <select id="mp-queue-status" name="status" class="kg-field">
                    <option value="">Tümü</option>
                    @foreach ($statuses as $status)
                        <option value="{{ $status->value }}" @selected(request('status') === $status->value)>{{ $status->label() }}</option>
                    @endforeach
                </select>
            </div>
            <button class="kg-btn-secondary">Filtrele</button>
            @if (request()->filled('marketplace') || request()->filled('status'))
                <a href="{{ route('admin.marketplace.queue') }}" class="pb-2 text-sm text-ink-500 hover:underline">Temizle</a>
            @endif
        </div>
    </form>

    <div class="kg-card overflow-hidden">
        <div class="admin-table-wrap">
            <table class="kg-table">
                <thead>
                    <tr>
                        <th>Ürün</th>
                        <th>Pazaryeri</th>
                        <th>Durum</th>
                        <th>Hata / not</th>
                        <th>Retry</th>
                        <th>Güncelleme</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        <tr>
                            <td>
                                @if ($row->product)
                                    <a href="{{ route('admin.products.edit', $row->product) }}" class="font-medium text-brand-600 hover:underline">{{ $row->product->name }}</a>
                                    <div class="text-xs text-ink-500">{{ $row->product->sku }}</div>
                                @else
                                    <span class="text-ink-500">#{{ $row->product_id }}</span>
                                @endif
                            </td>
                            <td>{{ $row->marketplace?->label() ?? $row->marketplace }}</td>
                            <td>
                                <span class="kg-badge {{ $row->status->badgeClasses() }}">{{ $row->status->label() }}</span>
                            </td>
                            <td class="max-w-xs text-sm text-ink-600">
                                {{ $row->error_message ?: '—' }}
                            </td>
                            <td class="tabular-nums text-sm text-ink-600">{{ $row->retry_count }}</td>
                            <td class="whitespace-nowrap text-xs text-ink-500">{{ $row->updated_at?->format('d.m.Y H:i') }}</td>
                            <td class="text-right">
                                @can(\App\Support\Auth\Permissions::MARKETPLACE_MANAGE)
                                    <form method="POST" action="{{ route('admin.marketplace.products.retry', $row) }}" class="inline">
                                        @csrf
                                        <button class="text-sm text-brand-600 hover:underline">Tekrar</button>
                                    </form>
                                @endcan
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="admin-empty">Kuyruk boş — hata veya bekleyen kayıt yok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-4">{{ $rows->links() }}</div>
@endsection
