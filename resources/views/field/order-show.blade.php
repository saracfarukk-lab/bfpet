@extends('field.layouts.app')

@section('title', 'Sipariş '.$order->number)
@section('heading', 'Sipariş '.$order->number)
@section('subheading', $order->company_title ?: $order->customerName())
@section('back', route('field.index'))

@section('content')
    <div @if (session('order_saved')) data-order-saved="{{ $order->customer_id }}" @endif>
        @if (session('order_saved'))
            <p class="notice notice--ok" role="status">Sipariş kaydedildi ve ofis paneline düştü.</p>
        @endif

        <dl class="facts">
            <div><dt>Toplam (KDV dahil)</dt><dd class="facts__total">{{ number_format((float) $order->grand_total, 2, ',', '.') }} ₺</dd></div>
            <div><dt>Ödeme</dt><dd>{{ $order->payment_method_title }}</dd></div>
            <div><dt>Durum</dt><dd>{{ $order->status->label() }}</dd></div>
            <div><dt>Tarih</dt><dd>{{ $order->placed_at?->timezone(config('kosar.field.timezone'))->format('d.m.Y H:i') }}</dd></div>
            @if ($order->customer_note)
                <div><dt>Not</dt><dd>{{ $order->customer_note }}</dd></div>
            @endif
        </dl>

        <ul class="lines">
            @foreach ($order->items as $item)
                @php($image = $item->variation?->image ?? $item->product?->featuredImage())
                <li>
                    <span class="photo">@if ($image)<img src="{{ $image->displayUrl() }}" alt="" loading="lazy">@endif</span>
                    <span class="lines__text">
                        <b>{{ $item->name }}</b>
                        <small>{{ $item->sku }}</small>
                        <span>{{ $item->quantity }} × {{ number_format((float) $item->unit_price, 2, ',', '.') }} ₺</span>
                    </span>
                    <strong>{{ number_format((float) $item->total, 2, ',', '.') }} ₺</strong>
                </li>
            @endforeach
        </ul>

        <div class="stack">
            <a class="btn btn--primary btn--block" href="{{ route('field.index') }}">Sıradaki müşteri</a>
            <a class="btn btn--block" href="{{ $whatsappUrl }}" target="_blank" rel="noopener noreferrer">Özeti WhatsApp ile gönder</a>
            @if ($order->customer)
                <a class="btn btn--block" href="{{ route('field.orders.create', $order->customer) }}">Aynı müşteriye yeni sipariş</a>
            @endif
        </div>
    </div>
@endsection
