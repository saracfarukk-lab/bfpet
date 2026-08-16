@extends('admin.layouts.app')

@section('title', 'İletişim mesajları')

@section('content')
    @include('admin.quotes._nav')

    <x-admin.page-intro title="İletişim mesajları" :meta="'Gelen kutusu · '.number_format($inquiries->total(), 0, ',', '.').' kayıt'" />

    <div class="admin-status-chips mb-5">
        <a href="{{ route('admin.contact-messages.index', request()->except('status', 'page')) }}"
           @class(['admin-status-chip', 'is-active' => ! request()->filled('status')])>
            Tümü
        </a>
        @foreach ($statuses as $status)
            <a href="{{ route('admin.contact-messages.index', array_merge(request()->except('page'), ['status' => $status->value])) }}"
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
                <input type="search" name="q" value="{{ request('q') }}" class="kg-field" placeholder="Ad, e-posta, konu">
            </div>
            <button type="submit" class="kg-btn-secondary">Filtrele</button>
            @if (request()->filled('q') || request()->filled('status'))
                <a href="{{ route('admin.contact-messages.index') }}" class="pb-2 text-sm text-ink-500 hover:underline">Temizle</a>
            @endif
        </form>
    </div>

    <x-admin.list-card title="Liste" :meta="$inquiries->firstItem() ? $inquiries->firstItem().'–'.$inquiries->lastItem().' / '.number_format($inquiries->total(), 0, ',', '.') : '0 kayıt'">
        <table class="kg-table kg-table-dense">
            <thead>
                <tr>
                    <th>Gönderen</th>
                    <th>Konu</th>
                    <th>Durum</th>
                    <th>Tarih</th>
                    <th class="text-right">İşlem</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($inquiries as $inquiry)
                    <tr>
                        <td class="font-medium">{{ $inquiry->name }}<div class="text-xs text-ink-500">{{ $inquiry->email }}</div></td>
                        <td>{{ $inquiry->subject ?: '—' }}</td>
                        <td><span class="kg-badge {{ $inquiry->status->badgeClasses() }}">{{ $inquiry->status->label() }}</span></td>
                        <td class="text-ink-500 whitespace-nowrap">{{ $inquiry->created_at?->format('d.m.Y H:i') }}</td>
                        <td class="text-right">
                            <a href="{{ route('admin.contact-messages.show', $inquiry) }}" class="kg-btn-ghost px-2 py-1 text-xs">Aç</a>
                        </td>
                    </tr>
                @empty
                    <x-admin.empty-row colspan="5" title="Mesaj yok" />
                @endforelse
            </tbody>
        </table>
    </x-admin.list-card>
    <div class="mt-4">{{ $inquiries->links() }}</div>
@endsection
