@if ($template ?? null)
    <h1>{{ $template->render('title', $params) }}</h1>
    <p>{!! nl2br(e($template->render('body', $params))) !!}</p>
    @if ($template->button_label)
        <p><a href="{{ $template->render('button_url', $params) }}">{{ $template->render('button_label', $params) }}</a></p>
    @endif
@else
    <p>Merhaba {{ $order->customerName() }},</p>
    <p>{{ $order->number }} numaralı siparişiniz için ödeme henüz tamamlanmadı.</p>
    <p>Tutar: {{ \App\Support\Storefront\Money::format($order->grand_total) }}</p>
    <p><a href="{{ url('/odeme/pay/'.$order->number) }}">Ödemeyi tamamla</a></p>
@endif
