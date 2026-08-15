@extends('admin.layouts.app')

@section('title', 'Teklif '.$quote->reference)

@section('content')
    @include('admin.quotes._nav')

    <div class="mb-6 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h2 class="text-lg font-semibold">{{ $quote->reference }}</h2>
            <p class="text-sm text-ink-500">{{ $quote->created_at?->format('d.m.Y H:i') }}</p>
        </div>
        <span class="kg-badge {{ $quote->status->badgeClasses() }}">{{ $quote->status->label() }}</span>
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="lg:col-span-2 space-y-6">
            <div class="kg-card space-y-2 p-5 text-sm">
                <p><span class="text-ink-500">Ad</span> · {{ $quote->name }}</p>
                <p><span class="text-ink-500">Firma</span> · {{ $quote->company ?: '—' }}</p>
                <p><span class="text-ink-500">Telefon</span> · {{ $quote->phone }}</p>
                <p><span class="text-ink-500">E-posta</span> · {{ $quote->email }}</p>
                <p><span class="text-ink-500">Şehir</span> · {{ $quote->city ?: '—' }}</p>
                <p><span class="text-ink-500">Sektör</span> · {{ $quote->sector ?: '—' }}</p>
                <p><span class="text-ink-500">Ürün</span> · {{ $quote->product?->name ?? '—' }}</p>
                <p><span class="text-ink-500">Adet</span> · {{ $quote->quantity }}</p>
                @if ($quote->note)
                    <p class="pt-3 border-t border-ink-100">{{ $quote->note }}</p>
                @endif
            </div>
        </div>
        <form method="POST" action="{{ route('admin.quotes.update', $quote) }}" class="kg-card space-y-3 p-5">
            @csrf
            @method('PUT')
            <h3 class="font-medium">Durum</h3>
            <select name="status" class="kg-field">
                @foreach ($statuses as $status)
                    <option value="{{ $status->value }}" @selected($quote->status === $status)>{{ $status->label() }}</option>
                @endforeach
            </select>
            <textarea name="internal_note" rows="4" class="kg-field h-28" placeholder="İç not">{{ old('internal_note', $quote->internal_note) }}</textarea>
            <button class="kg-btn-primary">Kaydet</button>
        </form>
    </div>
@endsection
