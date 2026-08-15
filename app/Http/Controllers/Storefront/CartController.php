<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Exceptions\CartException;
use App\Http\Controllers\Controller;
use App\Services\Cart\CartManager;
use App\Services\Installments\InstallmentTable;
use App\Services\Seo\SeoRenderer;
use App\Support\Storefront\ProductQuery;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CartController extends Controller
{
    public function __construct(
        private readonly SeoRenderer $seo,
        private readonly CartManager $carts,
        private readonly InstallmentTable $installments,
    ) {}

    public function show(): View
    {
        $cart = $this->carts->current();
        $totals = $this->carts->totals($cart);
        $related = $cart === null || $cart->items->isEmpty()
            ? collect()
            : ProductQuery::relatedTo($cart->items->map->product->filter(), 4);

        return view('site.cart', [
            'cart' => $cart,
            'totals' => $totals,
            'related' => $related,
            'installmentRows' => $this->installments->rows($totals->grand),
            'seo' => $this->seo->utility('Sepet', '/sepet/'),
        ]);
    }

    public function add(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'quantity' => ['nullable', 'integer', 'min:1', 'max:99'],
            'variation_id' => ['nullable', 'integer'],
            'intent' => ['nullable', 'in:cart,buy'],
        ]);

        try {
            $this->carts->add(
                (int) $data['product_id'],
                (int) ($data['quantity'] ?? 1),
                isset($data['variation_id']) ? (int) $data['variation_id'] : null,
            );
        } catch (CartException $exception) {
            return back()->withErrors(['cart' => $exception->getMessage()]);
        }

        if (($data['intent'] ?? 'cart') === 'buy') {
            return redirect('/odeme/');
        }

        return redirect('/sepet/')->with('status', 'Ürün sepete eklendi.');
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'item_id' => ['required', 'integer'],
            'quantity' => ['required', 'integer', 'min:0', 'max:99'],
        ]);

        try {
            $this->carts->updateQuantity((int) $data['item_id'], (int) $data['quantity']);
        } catch (CartException $exception) {
            return back()->withErrors(['cart' => $exception->getMessage()]);
        }

        return back()->with('status', 'Sepet güncellendi.');
    }

    public function remove(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'item_id' => ['required', 'integer'],
        ]);

        try {
            $this->carts->remove((int) $data['item_id']);
        } catch (CartException $exception) {
            return back()->withErrors(['cart' => $exception->getMessage()]);
        }

        return back()->with('status', 'Ürün sepetten çıkarıldı.');
    }

    public function coupon(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:60'],
        ]);

        try {
            $this->carts->applyCoupon($data['code']);
        } catch (CartException $exception) {
            return back()->withErrors(['coupon' => $exception->getMessage()]);
        }

        return back()->with('status', 'Kupon uygulandı.');
    }

    public function removeCoupon(): RedirectResponse
    {
        try {
            $this->carts->removeCoupon();
        } catch (CartException $exception) {
            return back()->withErrors(['coupon' => $exception->getMessage()]);
        }

        return back()->with('status', 'Kupon kaldırıldı.');
    }
}
