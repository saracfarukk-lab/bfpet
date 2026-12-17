<nav class="mb-8 flex flex-wrap gap-3 text-sm">
    <a href="{{ route('account.show') }}" class="{{ request()->routeIs('account.show') ? 'font-semibold text-gray-950' : 'text-gray-600 hover:underline' }}">Özet</a>
    <a href="{{ route('account.orders') }}" class="{{ request()->routeIs('account.orders*') ? 'font-semibold text-gray-950' : 'text-gray-600 hover:underline' }}">Siparişler</a>
    <a href="{{ route('account.quick-order') }}" class="{{ request()->routeIs('account.quick-order*') ? 'font-semibold text-gray-950' : 'text-gray-600 hover:underline' }}">Hızlı sipariş</a>
    <a href="{{ route('account.addresses') }}" class="{{ request()->routeIs('account.addresses') ? 'font-semibold text-gray-950' : 'text-gray-600 hover:underline' }}">Adresler</a>
    <a href="{{ route('account.profile') }}" class="{{ request()->routeIs('account.profile') ? 'font-semibold text-gray-950' : 'text-gray-600 hover:underline' }}">Hesap</a>
    <form method="POST" action="{{ route('account.logout') }}">
        @csrf
        <button type="submit" class="text-gray-600 hover:underline">Çıkış</button>
    </form>
</nav>
