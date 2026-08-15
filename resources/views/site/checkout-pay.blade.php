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

        @if ($session?->iframeUrl)
            <div class="mt-8 overflow-hidden rounded-theme-base border border-gray-100">
                <iframe src="{{ $session->iframeUrl }}" title="PayTR ödeme" class="h-[720px] w-full"></iframe>
            </div>
            <script>
                if (window.top !== window.self) {
                    window.top.location = @json(route('checkout.thanks'));
                }
            </script>
        @elseif ($session?->wasDryRun)
            <div class="mt-8 rounded-theme-base border border-amber-200 bg-amber-50 p-6 text-sm text-amber-950">
                <p class="font-medium">Canlı ödeme kapalı (dry-run)</p>
                <p class="mt-2">PayTR / N Kolay’a gerçek istek atılmadı. Referans: <code>{{ $session->merchantOid }}</code></p>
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
