@extends('admin.layouts.app')

@section('title', 'İletişim mesajı')

@section('content')
    @include('admin.quotes._nav')

    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h2 class="text-lg font-semibold">{{ $inquiry->name }}</h2>
            <p class="text-sm text-ink-500">{{ $inquiry->created_at?->format('d.m.Y H:i') }}</p>
        </div>
        <div class="flex items-center gap-3">
            <span class="kg-badge {{ $inquiry->status->badgeClasses() }}">{{ $inquiry->status->label() }}</span>
            <form method="POST" action="{{ route('admin.contact-messages.destroy', $inquiry) }}" data-confirm="Mesaj silinsin mi?">
                @csrf
                @method('DELETE')
                <button class="kg-btn-danger text-xs">Sil</button>
            </form>
        </div>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 kg-card space-y-2 p-5 text-sm">
            <p><span class="text-ink-500">Telefon</span> · {{ $inquiry->phone }}</p>
            <p><span class="text-ink-500">E-posta</span> · {{ $inquiry->email }}</p>
            <p><span class="text-ink-500">Konu</span> · {{ $inquiry->subject ?: '—' }}</p>
            <p class="pt-3 border-t border-ink-100 whitespace-pre-wrap">{{ $inquiry->message }}</p>
        </div>
        <form method="POST" action="{{ route('admin.contact-messages.update', $inquiry) }}" class="kg-card space-y-3 p-5">
            @csrf
            @method('PUT')
            <h3 class="font-medium">Durum</h3>
            <select name="status" class="kg-field">
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected($inquiry->status === $status)>{{ $status->label() }}</option>
                @endforeach
            </select>
            <textarea name="internal_note" rows="4" class="kg-field h-28" placeholder="İç not">{{ old('internal_note', $inquiry->internal_note) }}</textarea>
            <button class="kg-btn-primary">Kaydet</button>
        </form>
    </div>
@endsection
