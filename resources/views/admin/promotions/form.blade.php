@extends('admin.layouts.app')

@php($isNew = ! $promotion->exists)

@section('title', $isNew ? 'Yeni kampanya' : 'Kampanya · '.$promotion->name)

@section('content')
    <form method="POST"
          action="{{ $isNew ? route('admin.promotions.store') : route('admin.promotions.update', $promotion) }}"
          class="kg-card max-w-xl space-y-4 p-6">
        @csrf
        @unless ($isNew)
            @method('PUT')
        @endunless

        <div>
            <label class="kg-label">Ad</label>
            <input name="name" value="{{ old('name', $promotion->name) }}" class="kg-field" required>
        </div>
        <div>
            <label class="kg-label">Tür</label>
            <select name="type" class="kg-field">
                @foreach ([
                    'percent' => 'Yüzde indirim',
                    'fixed' => 'Sabit tutar',
                    'free_shipping' => 'Ücretsiz kargo',
                    'buy_x_get_y' => 'Al X bedava Y',
                ] as $value => $label)
                    <option value="{{ $value }}" @selected(old('type', $promotion->type) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="kg-label">Değer (yüzde / tutar)</label>
                <input name="value" type="number" step="0.01" min="0" value="{{ old('value', $promotion->value) }}" class="kg-field">
            </div>
            <div>
                <label class="kg-label">Minimum sepet</label>
                <input name="min_cart" type="number" step="0.01" min="0" value="{{ old('min_cart', $promotion->min_cart) }}" class="kg-field">
            </div>
            <div>
                <label class="kg-label">Al (X)</label>
                <input name="buy_qty" type="number" min="1" value="{{ old('buy_qty', $promotion->buy_qty) }}" class="kg-field">
            </div>
            <div>
                <label class="kg-label">Bedava (Y)</label>
                <input name="free_qty" type="number" min="1" value="{{ old('free_qty', $promotion->free_qty) }}" class="kg-field">
            </div>
            <div>
                <label class="kg-label">Öncelik</label>
                <input name="priority" type="number" value="{{ old('priority', $promotion->priority ?? 0) }}" class="kg-field">
            </div>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="kg-label">Başlangıç</label>
                <input name="starts_at" type="datetime-local" value="{{ old('starts_at', optional($promotion->starts_at)->format('Y-m-d\TH:i')) }}" class="kg-field">
            </div>
            <div>
                <label class="kg-label">Bitiş</label>
                <input name="ends_at" type="datetime-local" value="{{ old('ends_at', optional($promotion->ends_at)->format('Y-m-d\TH:i')) }}" class="kg-field">
            </div>
        </div>
        <label class="flex items-center gap-2 text-sm">
            <input type="hidden" name="auto_apply" value="0">
            <input type="checkbox" name="auto_apply" value="1" @checked(old('auto_apply', $promotion->auto_apply ?? true))>
            Sepette otomatik uygula
        </label>
        <label class="flex items-center gap-2 text-sm">
            <input type="hidden" name="active" value="0">
            <input type="checkbox" name="active" value="1" @checked(old('active', $promotion->active ?? true))>
            Aktif
        </label>
        <div class="flex gap-3">
            <button class="kg-btn-primary">Kaydet</button>
            <a href="{{ route('admin.promotions.index') }}" class="kg-btn-secondary">Vazgeç</a>
        </div>
    </form>
@endsection
