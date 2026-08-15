@extends('admin.layouts.app')

@section('title', 'İletişim mesajları')

@section('content')
    @include('admin.quotes._nav')

    <form method="GET" class="kg-card mb-5 flex flex-wrap items-end gap-3 p-4">
        <div class="min-w-56 flex-1">
            <label class="kg-label text-xs">Ara</label>
            <input type="search" name="q" value="{{ request('q') }}" class="kg-field" placeholder="Ad, e-posta, konu">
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
                    <th>Gönderen</th>
                    <th>Konu</th>
                    <th>Durum</th>
                    <th>Tarih</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($inquiries as $inquiry)
                    <tr>
                        <td class="font-medium">{{ $inquiry->name }}<div class="text-xs text-ink-500">{{ $inquiry->email }}</div></td>
                        <td>{{ $inquiry->subject ?: '—' }}</td>
                        <td><span class="kg-badge {{ $inquiry->status->badgeClasses() }}">{{ $inquiry->status->label() }}</span></td>
                        <td class="text-ink-500">{{ $inquiry->created_at?->format('d.m.Y H:i') }}</td>
                        <td class="text-right"><a href="{{ route('admin.contact-messages.show', $inquiry) }}" class="text-sm text-brand-600 hover:underline">Aç</a></td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-ink-500">Mesaj yok.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $inquiries->links() }}</div>
@endsection
