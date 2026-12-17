@extends('site.layouts.app')

@section('content')
    <div class="sf-wrap py-12" data-wholesale-page>
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div>
                <h1 class="text-3xl font-medium text-gray-950">Toptan Alım</h1>
                <p class="mt-2 max-w-2xl text-sm text-gray-600">
                    BF Pet bayileri 7/24 kendi hesaplarından toplu sipariş verebilir. Fiyatlar yalnızca onaylı bayi hesaplarına gösterilir.
                </p>
            </div>
            @if ($canSeePrices && $customer)
                <div class="flex flex-wrap gap-2">
                    <a href="{{ route('account.quick-order') }}" class="sf-btn-secondary">Kodla hızlı sipariş</a>
                    <a href="{{ route('account.orders') }}" class="sf-btn-secondary">Siparişlerim</a>
                    <a href="{{ route('cart.show') }}" class="sf-btn-primary">Sepete git</a>
                </div>
            @endif
        </div>

        @if (! $canSeePrices)
            <div class="mt-8 grid gap-4 md:grid-cols-3" data-wholesale-guest>
                <div class="rounded-theme-base border border-gray-100 p-5">
                    <p class="text-sm font-semibold text-gray-950">1. Bayi başvurusu</p>
                    <p class="mt-1 text-sm text-gray-600">Firma unvanı ve vergi bilgilerinizle başvurun.</p>
                </div>
                <div class="rounded-theme-base border border-gray-100 p-5">
                    <p class="text-sm font-semibold text-gray-950">2. Yönetici onayı</p>
                    <p class="mt-1 text-sm text-gray-600">Hesabınız onaylanınca e-posta ile bilgilendirilirsiniz.</p>
                </div>
                <div class="rounded-theme-base border border-gray-100 p-5">
                    <p class="text-sm font-semibold text-gray-950">3. Bayi fiyatlarıyla sipariş</p>
                    <p class="mt-1 text-sm text-gray-600">Size özel fiyatları görün, toplu sipariş verin, cari hesabınıza yazdırın.</p>
                </div>
            </div>
            <div class="mt-6">
                @include('site.partials.dealer-price-notice')
            </div>
        @elseif ($credit)
            <div class="mt-8 grid gap-4 sm:grid-cols-3" aria-label="Cari hesap">
                <div class="rounded-theme-base border border-gray-100 p-5">
                    <p class="text-sm text-gray-500">Cari limit</p>
                    <p class="mt-1 text-xl font-medium text-gray-950">{{ \App\Support\Storefront\Money::format($credit['limit']) }}</p>
                </div>
                <div class="rounded-theme-base border border-gray-100 p-5">
                    <p class="text-sm text-gray-500">Tahsil edilmemiş</p>
                    <p class="mt-1 text-xl font-medium text-gray-950">{{ \App\Support\Storefront\Money::format($credit['used']) }}</p>
                </div>
                <div class="rounded-theme-base border border-gray-100 p-5">
                    <p class="text-sm text-gray-500">Kullanılabilir limit</p>
                    <p class="mt-1 text-xl font-medium text-gray-950">{{ \App\Support\Storefront\Money::format($credit['available']) }}</p>
                </div>
            </div>
        @endif

        <form method="GET" action="{{ route('wholesale') }}" class="mt-8 flex max-w-md gap-2" role="search">
            <label for="wholesale-q" class="sr-only">Ürün adı veya kodu</label>
            <input id="wholesale-q" type="search" name="q" value="{{ $search }}" placeholder="Ürün adı veya kodu" class="w-full rounded-theme-base border border-gray-200 px-3 py-2 text-sm">
            <button type="submit" class="sf-btn-secondary">Ara</button>
        </form>

        @if ($errors->any())
            <div class="mt-6 rounded-theme-base bg-red-50 px-4 py-3 text-sm text-red-800" role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        @php($orderable = $canSeePrices && $customer)
        @if ($orderable)
            <form method="POST" action="{{ route('account.quick-order.store') }}" class="mt-6" data-wholesale-form>
                @csrf
                <input type="hidden" name="skip_empty" value="1">
        @endif

        <div class="mt-6 overflow-x-auto rounded-theme-base border border-gray-100">
            <table class="min-w-full text-sm">
                <thead class="bg-gray-50 text-left text-gray-600">
                    <tr>
                        <th scope="col" class="px-4 py-3 font-medium">Ürün kodu</th>
                        <th scope="col" class="px-4 py-3 font-medium">Ürün</th>
                        <th scope="col" class="px-4 py-3 font-medium">Stok</th>
                        <th scope="col" class="px-4 py-3 text-right font-medium">Bayi fiyatı</th>
                        @if ($orderable)
                            <th scope="col" class="px-4 py-3 text-right font-medium">Adet</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse ($rows as $i => $row)
                        <tr>
                            <td class="px-4 py-3 font-mono text-xs text-gray-700">{{ $row['code'] }}</td>
                            <td class="px-4 py-3">
                                <a href="{{ $row['product']->url() }}" class="text-gray-950 hover:underline">{{ $row['name'] }}</a>
                            </td>
                            <td class="px-4 py-3">
                                @if ($row['in_stock'])
                                    <span class="text-green-700">Stokta</span>
                                @else
                                    <span class="text-gray-400">Tükendi</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-right" data-wholesale-price>
                                @if ($canSeePrices && $row['price'] !== null)
                                    <span class="font-medium text-gray-950">{{ \App\Support\Storefront\Money::format($row['price']) }}</span>
                                @else
                                    <span class="text-gray-400">Bayilere özel</span>
                                @endif
                            </td>
                            @if ($orderable)
                                <td class="px-4 py-3 text-right">
                                    <input type="hidden" name="rows[{{ $i }}][code]" value="{{ $row['code'] }}">
                                    <label class="sr-only" for="qty-{{ $i }}">{{ $row['name'] }} adet</label>
                                    <input id="qty-{{ $i }}" type="number" name="rows[{{ $i }}][quantity]" min="0" max="100000" value="0" class="w-20 rounded-theme-base border border-gray-200 px-2 py-1 text-right" @disabled(! $row['in_stock'] || ! $row['code'])>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $orderable ? 5 : 4 }}" class="px-4 py-8 text-center text-gray-500">Ürün bulunamadı.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($orderable)
                <div class="mt-4 flex justify-end">
                    <button type="submit" class="sf-btn-primary">Seçilenleri sepete ekle</button>
                </div>
            </form>
        @endif

        <div class="mt-6">{{ $products->links() }}</div>
    </div>
@endsection
