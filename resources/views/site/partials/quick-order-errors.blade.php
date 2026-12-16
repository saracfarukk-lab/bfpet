@if (! empty(session('quick_order_errors')))
    <div class="mt-4 rounded-theme-base bg-amber-50 px-4 py-3 text-sm text-amber-900">
        <p class="font-medium">Sepete eklenemeyen ürünler:</p>
        <ul class="mt-2 list-disc space-y-1 pl-5">
            @foreach (session('quick_order_errors') as $error)
                <li><span class="font-mono">{{ $error['code'] }}</span>: {{ $error['message'] }}</li>
            @endforeach
        </ul>
    </div>
@endif
