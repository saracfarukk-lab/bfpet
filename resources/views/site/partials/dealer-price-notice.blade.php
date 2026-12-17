@php($dealer = \App\Support\Dealer\DealerAccess::current())
<div class="rounded-theme-base bg-gray-50 px-4 py-3 text-sm text-gray-700" data-dealer-price-notice>
    @if ($dealer === null)
        Fiyatları görmek ve sipariş vermek için
        <a href="{{ route('account.login') }}" class="font-medium underline">bayi girişi yapın</a>
        veya <a href="{{ route('account.register') }}" class="font-medium underline">bayi başvurusu</a> gönderin.
    @else
        Bayi hesabınız onaylandığında fiyatları görüp sipariş verebilirsiniz.
    @endif
</div>
