<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Enums\PaymentMethod;
use App\Exceptions\CartException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Storefront\CheckoutRequest;
use App\Models\Order;
use App\Services\Cart\CartManager;
use App\Services\Checkout\CheckoutService;
use App\Services\Customers\CreditAccount;
use App\Services\Installments\InstallmentTable;
use App\Services\Seo\SeoRenderer;
use App\Support\Geography\TurkishCities;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CheckoutController extends Controller
{
    public function __construct(
        private readonly SeoRenderer $seo,
        private readonly CartManager $carts,
        private readonly CheckoutService $checkout,
        private readonly InstallmentTable $installments,
        private readonly CreditAccount $credit,
    ) {}

    public function show(): View|RedirectResponse
    {
        $cart = $this->carts->current();
        $totals = $this->carts->totals($cart);

        if ($cart === null || $cart->items->isEmpty()) {
            return redirect('/sepet/')->withErrors(['cart' => 'Ödemeye geçmek için sepetinizde ürün olmalı.']);
        }

        $customer = auth('customer')->user();

        return view('site.checkout', [
            'cart' => $cart,
            'totals' => $totals,
            'installmentRows' => $this->installments->rows($totals->grand),
            'paymentMethods' => PaymentMethod::availableFor($customer),
            'credit' => $customer !== null && $this->credit->hasAccount($customer) ? $this->credit->summary($customer) : null,
            'customer' => $customer,
            'billing' => $customer?->defaultAddress('billing')?->toSnapshot()
                ?? $customer?->defaultAddress('shipping')?->toSnapshot()
                ?? [],
            'shipping' => $customer?->defaultAddress('shipping')?->toSnapshot() ?? [],
            'cities' => TurkishCities::names(),
            'seo' => $this->seo->utility('Ödeme', '/odeme/'),
        ]);
    }

    public function store(CheckoutRequest $request): RedirectResponse
    {
        $cart = $this->carts->current();

        if ($cart === null || $cart->items->isEmpty()) {
            return redirect('/sepet/')->withErrors(['cart' => 'Ödemeye geçmek için sepetinizde ürün olmalı.']);
        }

        try {
            $order = $this->checkout->place(
                $cart,
                $request->payload(),
                $request->user('customer'),
                (string) $request->ip(),
                (string) $request->userAgent(),
            );
        } catch (CartException $exception) {
            return redirect('/sepet/')->withErrors(['cart' => $exception->getMessage()]);
        }

        $request->session()->put('checkout.order_id', $order->id);

        if ($order->payment_method === PaymentMethod::OnAccount->value) {
            return redirect()->route('checkout.thanks');
        }

        return redirect()->route('checkout.pay', $order);
    }

    public function thanks(Request $request): View|RedirectResponse
    {
        $orderId = $request->session()->get('checkout.order_id');

        if (! $orderId) {
            return redirect('/sepet/');
        }

        $order = Order::query()
            ->with('items')
            ->find($orderId);

        if ($order === null) {
            return redirect('/sepet/');
        }

        return view('site.checkout-thanks', [
            'order' => $order,
            'seo' => $this->seo->utility('Sipariş alındı', '/odeme/alindi/'),
        ]);
    }
}
