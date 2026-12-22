@extends('field.layouts.app')

@section('title', $customer->displayName())
@section('heading', $customer->displayName())
@section('subheading', $credit ? 'Kullanılabilir cari limit: '.number_format($credit['available'], 2, ',', '.').' ₺' : ($customer->fullName().' · '.$customer->phone))
@section('back', route('field.index'))
@section('body_class', 'has-bar')

@section('top_action')
    <a class="top__link" href="{{ route('field.customers.edit', $customer) }}">Cari bilgisi</a>
@endsection

@section('content')
    @unless ($canOrder)
        <p class="notice notice--warn">Bu cari yönetici onayı bekliyor. Onaylandığında fiyatlar açılır ve sipariş girebilirsiniz.</p>
    @else
        <div data-order
             data-customer="{{ $customer->id }}"
             data-token="{{ $token }}"
             data-credit="{{ $credit['available'] ?? '' }}"
             data-max="{{ (int) config('kosar.field.max_line_quantity', 9999) }}">
            <script type="application/json" data-catalog>{!! json_encode($catalog, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) !!}</script>

            <div class="filters">
                <input type="search" data-search placeholder="Ürün adı, stok kodu veya barkod" aria-label="Ürün ara" autocomplete="off">
                <div class="chips" data-chips role="group" aria-label="Kategori"></div>
            </div>

            <div class="grid" data-grid></div>
            <p class="empty" data-empty hidden>Bu aramayla eşleşen ürün yok.</p>

            <div class="bar" data-bar>
                <div>
                    <strong data-total>0,00 ₺</strong>
                    <span data-count>Henüz ürün seçilmedi</span>
                </div>
                <button type="button" class="btn btn--primary" data-review disabled>Siparişi gözden geçir</button>
            </div>

            <dialog class="sheet" data-options aria-labelledby="options-title">
                <div class="sheet__head">
                    <h2 id="options-title" data-options-title></h2>
                    <button type="button" class="sheet__close" data-close>Tamam</button>
                </div>
                <div class="sheet__body" data-options-list></div>
            </dialog>

            <dialog class="sheet" data-summary aria-labelledby="summary-title">
                <form method="POST" action="{{ route('field.orders.store', $customer) }}" data-form>
                    @csrf
                    <input type="hidden" name="client_token" data-token-input>
                    <div data-hidden></div>

                    <div class="sheet__head">
                        <h2 id="summary-title">Sipariş özeti</h2>
                        <button type="button" class="sheet__close" data-close>Listeye dön</button>
                    </div>

                    <div class="sheet__body">
                        <div data-summary-list></div>

                        <fieldset class="pay">
                            <legend>Ödeme şekli</legend>
                            @if ($credit)
                                <label>
                                    <input type="radio" name="payment_method" value="on_account" required data-on-account>
                                    <span>Cari hesaba yaz
                                        <small data-credit-note>Kullanılabilir limit {{ number_format($credit['available'], 2, ',', '.') }} ₺</small>
                                    </span>
                                </label>
                            @endif
                            <label>
                                <input type="radio" name="payment_method" value="field_collection" required @checked(! $credit)>
                                <span>Teslimatta / elden tahsilat</span>
                            </label>
                        </fieldset>

                        <div class="field">
                            <label for="note">Sipariş notu <span>(isteğe bağlı)</span></label>
                            <textarea id="note" name="note" rows="2" maxlength="1000" data-note></textarea>
                        </div>
                    </div>

                    <div class="sheet__foot">
                        <div><span>Toplam (KDV dahil)</span><strong data-summary-total></strong></div>
                        <button class="btn btn--primary" data-submit>Siparişi kaydet</button>
                    </div>
                </form>
            </dialog>
        </div>
    @endunless
@endsection
