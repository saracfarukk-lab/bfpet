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
    <p>{{ $order->number }} numaralı siparişinizin güncel durumu: <strong>{{ $order->status->label() }}</strong>.</p>
@endif
