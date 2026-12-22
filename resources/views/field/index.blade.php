@extends('field.layouts.app')

@section('title', 'Cariler')
@section('heading', 'Saha siparişi')
@section('subheading', auth()->user()->name)

@section('top_action')
    <form method="POST" action="{{ route('admin.logout') }}">
        @csrf
        <button class="top__link">Çıkış</button>
    </form>
@endsection

@section('content')
    <a class="btn btn--primary btn--block" href="{{ route('field.customers.create') }}">Yeni cari kaydet</a>

    @if ($today->isNotEmpty())
        <details class="today">
            <summary>
                <span>Bugün aldığınız siparişler: {{ $today->count() }}</span>
                <strong>{{ number_format((float) $today->sum('grand_total'), 2, ',', '.') }} ₺</strong>
            </summary>
            <ul>
                @foreach ($today as $order)
                    <li>
                        <a href="{{ route('field.orders.show', $order) }}">
                            <span>{{ $order->company_title ?: $order->customerName() }}</span>
                            <strong>{{ number_format((float) $order->grand_total, 2, ',', '.') }} ₺</strong>
                        </a>
                    </li>
                @endforeach
            </ul>
        </details>
    @endif

    <form class="search" method="GET" action="{{ route('field.index') }}" role="search">
        <input type="search" name="q" value="{{ $search }}" placeholder="Firma, yetkili, telefon, vergi no" aria-label="Cari ara" autocomplete="off">
        <button class="btn">Ara</button>
    </form>

    @if ($customers->isEmpty())
        <p class="empty">
            @if ($search !== '')
                “{{ $search }}” ile eşleşen cari yok. Yeni cari kaydedebilir veya başka bir bilgiyle arayabilirsiniz.
            @else
                Henüz cari yok. İlk cariyi kaydedince burada görünür.
            @endif
        </p>
    @else
        <ul class="customers">
            @foreach ($customers as $customer)
                @php($place = $customer->addresses->first())
                <li>
                    <a href="{{ route('field.orders.create', $customer) }}">
                        <span class="customers__name">{{ $customer->displayName() }}</span>
                        <span class="customers__meta">
                            {{ collect([$place ? trim($place->district.' '.$place->city) : null, $customer->phone])->filter()->implode(' · ') }}
                        </span>
                        @if (! $customer->isApproved())
                            <span class="customers__tag">Onay bekliyor</span>
                        @elseif ($customer->orders_max_placed_at)
                            <span class="customers__last">Son sipariş {{ \Illuminate\Support\Carbon::parse($customer->orders_max_placed_at)->timezone(config('kosar.field.timezone'))->format('d.m.Y') }}</span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
