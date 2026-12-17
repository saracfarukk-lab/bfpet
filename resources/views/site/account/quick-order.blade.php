@extends('site.layouts.app')

@section('content')
    <div class="sf-wrap py-10">
        <h1 class="text-3xl font-medium text-gray-950">Hızlı sipariş</h1>
        @include('site.account._nav')
        <p class="max-w-2xl text-sm text-gray-600">
            Ürün kodunu ve adedini yazın, ürünler sepetinize eklensin. Excel'den iki sütunu (kod ve adet) kopyalayıp
            aşağıdaki kutuya da yapıştırabilirsiniz.
        </p>

        @include('site.partials.quick-order-errors')
        @error('lines')
            <p class="mt-4 rounded-theme-base bg-red-50 px-4 py-3 text-sm text-red-700">{{ $message }}</p>
        @enderror

        <form method="POST" action="{{ route('account.quick-order.store') }}" class="mt-6 grid gap-8 lg:grid-cols-2">
            @csrf
            <section>
                <h2 class="text-lg font-medium">Kod ve adet</h2>
                <div class="mt-3 space-y-2">
                    @for ($i = 0; $i < 10; $i++)
                        <div class="flex gap-2">
                            <input name="rows[{{ $i }}][code]" value="{{ old("rows.$i.code") }}" class="sf-field flex-1 font-mono"
                                   placeholder="Ürün kodu" aria-label="Ürün kodu {{ $i + 1 }}" autocomplete="off">
                            <input name="rows[{{ $i }}][quantity]" value="{{ old("rows.$i.quantity", 1) }}" type="number" min="1"
                                   class="sf-field w-24" aria-label="Adet {{ $i + 1 }}">
                        </div>
                    @endfor
                </div>
            </section>
            <section>
                <h2 class="text-lg font-medium">Liste yapıştır</h2>
                <label for="quick-order-lines" class="mt-1 block text-sm text-gray-500">Her satıra bir ürün: <span class="font-mono">KOD ADET</span></label>
                <textarea id="quick-order-lines" name="lines" rows="12" class="mt-3 w-full rounded-[8px] border border-gray-200 px-3 py-2 font-mono text-sm"
                          placeholder="BF-1001 12&#10;BF-1002;24">{{ old('lines') }}</textarea>
            </section>
            <div class="lg:col-span-2">
                <button type="submit" class="sf-btn-primary">Sepete ekle</button>
            </div>
        </form>
    </div>
@endsection
