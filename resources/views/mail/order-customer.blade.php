@if ($template ?? null)
    <h1>{{ $template->render('title', $params) }}</h1>
    <p>{!! nl2br(e($template->render('body', $params))) !!}</p>
    @if (! empty($template->settings['show_items']))
        <ul>
            @foreach ($order->items as $item)
                <li>{{ $item->name }} × {{ $item->quantity }}</li>
            @endforeach
        </ul>
    @endif
    @if ($template->footer_note)
        <p style="color:#666;font-size:12px;">{{ $template->render('footer_note', $params) }}</p>
    @endif
@else
    <p>Merhaba {{ $order->customerName() }},</p>
    <p>Siparişiniz alındı. Sipariş numaranız <strong>{{ $order->number }}</strong>.</p>
    <p>Durum: {{ $order->status->label() }}</p>
    <p>Tutar: {{ \App\Support\Storefront\Money::format($order->grand_total) }}</p>
    <p>Ödeme: {{ $order->payment_method_title }}</p>
    <ul>
        @foreach ($order->items as $item)
            <li>{{ $item->name }} × {{ $item->quantity }}</li>
        @endforeach
    </ul>
@endif
