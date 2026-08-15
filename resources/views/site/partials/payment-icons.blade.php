@php
    $paymentIcons = $paymentIcons ?? [];
@endphp
@if ($paymentIcons !== [])
    <ul class="site-payment-cards flex flex-wrap items-center gap-2" aria-label="Ödeme yöntemleri">
        @foreach ($paymentIcons as $icon)
            <li>
                <img src="{{ $icon }}" alt="Ödeme" width="48" height="26" loading="lazy" decoding="async" class="h-[26px] w-auto">
            </li>
        @endforeach
    </ul>
@else
    <ul class="flex flex-wrap items-center gap-2 text-gray-400" aria-label="Ödeme yöntemleri">
        <li class="rounded bg-white px-2 py-1 text-[10px] font-semibold tracking-wide text-gray-800">VISA</li>
        <li class="rounded bg-white px-2 py-1 text-[10px] font-semibold tracking-wide text-gray-800">Mastercard</li>
        <li class="rounded bg-white px-2 py-1 text-[10px] font-semibold tracking-wide text-gray-800">Troy</li>
    </ul>
@endif
