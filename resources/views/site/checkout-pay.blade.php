@extends('site.layouts.app')

@section('content')
    <div class="sf-wrap max-w-3xl py-12">
        <h1 class="text-3xl font-medium text-gray-950">Ödeme</h1>
        <p class="mt-2 text-sm text-gray-500">Sipariş no <strong>{{ $order->number }}</strong> · {{ \App\Support\Storefront\Money::format($order->grand_total) }}</p>
        <p class="mt-1 text-sm text-gray-500">{{ $order->payment_method_title }}</p>

        @if ($error)
            <p class="mt-4 rounded-theme-base bg-red-50 px-4 py-3 text-sm text-red-700">{{ $error }}</p>
        @endif
        @error('payment')
            <p class="mt-4 rounded-theme-base bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</p>
        @enderror

        @if ($session?->iframeUrl && ! $error)
            <div class="mt-8 overflow-hidden rounded-theme-base border border-gray-100">
                <iframe src="{{ $session->iframeUrl }}" title="Kart ödeme" class="h-[720px] w-full"></iframe>
            </div>
            <script>
                if (window.top !== window.self) {
                    window.top.location = @json(route('checkout.thanks'));
                }
            </script>
        @elseif ($session?->formAction && $session?->formFields)
            @if ($error)
                <div class="mt-8 rounded-theme-base border border-amber-200 bg-amber-50 p-6 text-sm text-amber-950">
                    <p class="font-medium">Ödeme banka sayfasında tamamlanamadı.</p>
                    <p class="mt-2">Test modundaysanız paneldeki Token (sx) ve Secret’ın <strong>test</strong> değerleri olduğundan emin olun. Canlı anahtarlarla test VPOS boş sayfada kalabilir.</p>
                </div>
                <form id="nkolay-payment-form" action="{{ $session->formAction }}" method="post" class="mt-6">
                    @foreach ($session->formFields as $name => $value)
                        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                    @endforeach
                    <button type="submit" class="sf-btn-primary">Tekrar dene</button>
                    <a href="/sepet/" class="sf-btn-secondary ml-3">Sepete dön</a>
                </form>
            @else
                <div class="mt-8 rounded-theme-base border border-gray-100 bg-gray-50 p-6 text-sm text-gray-700">
                    <p>Güvenli ödeme sayfasına yönlendiriliyorsunuz…</p>
                </div>
                <form id="nkolay-payment-form" action="{{ $session->formAction }}" method="post">
                    @foreach ($session->formFields as $name => $value)
                        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
                    @endforeach
                    <noscript>
                        <button type="submit" class="sf-btn-primary mt-4">Ödeme işlemine devam et</button>
                    </noscript>
                </form>
                <script>
                    document.getElementById('nkolay-payment-form').submit();
                </script>
            @endif
        @elseif ($session?->wasDryRun)
            <div class="mt-8 rounded-theme-base border border-amber-200 bg-amber-50 p-6 text-sm text-amber-950">
                <p class="font-medium">Canlı ödeme kapalı (dry-run)</p>
                <p class="mt-2">Gerçek tahsilat isteği atılmadı. Referans: <code>{{ $session->merchantOid }}</code></p>
            </div>
            @if ($canSimulate)
                <div class="mt-6 flex flex-wrap gap-3">
                    <form method="POST" action="{{ route('checkout.simulate', $order) }}">
                        @csrf
                        <input type="hidden" name="result" value="success">
                        <button class="sf-btn-primary">Ödemeyi başarılı simüle et</button>
                    </form>
                    <form method="POST" action="{{ route('checkout.simulate', $order) }}">
                        @csrf
                        <input type="hidden" name="result" value="failed">
                        <button class="sf-btn-secondary">Başarısız simüle et</button>
                    </form>
                </div>
            @endif
        @endif
    </div>
@endsection
