<?php

declare(strict_types=1);

namespace App\Services\Cart;

use App\Exceptions\CartException;
use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Services\Checkout\CouponApplier;
use App\Services\Pricing\DealerPricing;
use App\Services\Stock\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;

class CartManager
{
    public function __construct(
        private readonly Request $request,
        private readonly StockService $stock,
        private readonly CouponApplier $coupons,
        private readonly PromotionApplier $promotions,
        private readonly DealerPricing $pricing,
    ) {}

    public function current(): ?Cart
    {
        $token = $this->token();

        if ($token === null) {
            return null;
        }

        return Cart::query()
            ->where('token', $token)
            ->with(['items.product.media', 'items.product.categories', 'items.variation.image'])
            ->first();
    }

    public function itemCount(): int
    {
        $cart = $this->current();

        return $cart === null ? 0 : $cart->itemCount();
    }

    public function add(int $productId, int $quantity = 1, ?int $variationId = null): Cart
    {
        $quantity = max(1, min($quantity, (int) config('kosar.checkout.max_line_quantity', 99)));
        $product = Product::query()->published()->with('variations')->find($productId);

        if ($product === null || ! $product->isPurchasable()) {
            throw new CartException('Bu ürün sepete eklenemez.');
        }

        if ($product->type->hasVariations()) {
            if ($variationId === null) {
                throw new CartException('Lütfen bir varyasyon seçin.');
            }

            $variation = $product->variations->firstWhere('id', $variationId);

            if ($variation === null || ! $variation->is_active) {
                throw new CartException('Seçilen varyasyon bulunamadı.');
            }
        } else {
            $variationId = null;
        }

        $cart = $this->remember();
        $item = $cart->items
            ->first(fn (CartItem $row): bool => $row->product_id === $productId
                && (int) $row->variation_key === (int) ($variationId ?? 0));

        $newQty = ($item?->quantity ?? 0) + $quantity;

        $this->assertStock($product, $newQty, $variationId);

        $unitPrice = $this->unitPrice($product, $variationId);

        if ($item === null) {
            $item = $cart->items()->create([
                'product_id' => $product->id,
                'product_variation_id' => $variationId,
                'variation_key' => $variationId ?? 0,
                'quantity' => $newQty,
                'unit_price' => $unitPrice,
            ]);
            $cart->setRelation('items', $cart->items->push($item));
        } else {
            $item->update(['quantity' => $newQty, 'unit_price' => $unitPrice]);
        }

        $this->touch($cart);

        return $cart->fresh(['items.product.media', 'items.variation']);
    }

    public function updateQuantity(int $itemId, int $quantity): Cart
    {
        $cart = $this->require();
        $item = $cart->items->firstWhere('id', $itemId);

        if ($item === null) {
            throw new CartException('Sepet satırı bulunamadı.');
        }

        if ($quantity < 1) {
            $item->delete();
            $this->touch($cart);

            return $cart->fresh(['items.product.media', 'items.variation']) ?? $cart;
        }

        $quantity = min($quantity, (int) config('kosar.checkout.max_line_quantity', 99));
        $product = $item->product;

        if ($product === null) {
            $item->delete();
            throw new CartException('Ürün artık satışta değil.');
        }

        $this->assertStock($product, $quantity, $item->product_variation_id);

        $item->update([
            'quantity' => $quantity,
            'unit_price' => $this->unitPrice($product, $item->product_variation_id),
        ]);

        $this->touch($cart);

        return $cart->fresh(['items.product.media', 'items.variation']) ?? $cart;
    }

    public function remove(int $itemId): Cart
    {
        $cart = $this->require();
        $cart->items()->whereKey($itemId)->delete();
        $this->touch($cart);

        return $cart->fresh(['items.product.media', 'items.variation']) ?? $cart;
    }

    public function applyCoupon(string $code): Cart
    {
        $cart = $this->require();
        $cart->loadMissing('items');

        if ($cart->items->isEmpty()) {
            throw new CartException('Boş sepete kupon uygulanamaz.');
        }

        $result = $this->coupons->evaluate($code, $cart->subtotal(), $this->customer());

        if ($result['error'] !== null || $result['coupon'] === null) {
            throw new CartException($result['error'] ?? 'Bu kupon geçerli değil.');
        }

        $cart->update(['coupon_code' => $result['coupon']->code]);
        $this->touch($cart);

        return $cart->fresh(['items.product.media', 'items.variation']) ?? $cart;
    }

    public function removeCoupon(): Cart
    {
        $cart = $this->require();
        $cart->update(['coupon_code' => null]);
        $this->touch($cart);

        return $cart->fresh(['items.product.media', 'items.variation']) ?? $cart;
    }

    public function totals(?Cart $cart = null): CartTotals
    {
        $cart ??= $this->current();

        if ($cart === null || $cart->items->isEmpty()) {
            return new CartTotals(0, 0, 0, 0, 0, true, null, null, null);
        }

        $cart->loadMissing(['items.product', 'customer']);
        $subtotal = $cart->subtotal();
        $coupon = $this->coupons->evaluate($cart->coupon_code, $subtotal, $cart->customer ?? $this->customer());

        $lines = $cart->items->map(fn ($item) => [
            'product' => $item->product,
            'quantity' => (int) $item->quantity,
            'line_total' => (float) $item->lineTotal(),
        ])->all();

        $promo = $this->promotions->autoBenefits($subtotal, $lines);

        $discount = round(min($subtotal, $coupon['discount'] + $promo['discount']), 2);
        $afterDiscount = max(0, $subtotal - $discount);
        $freeShipping = $this->qualifiesForFreeShipping($cart, $coupon['free_shipping'] || $promo['free_shipping']);
        $shipping = $freeShipping ? 0.0 : (float) config('kosar.shipping.flat_rate_amount', 0);
        $grand = $afterDiscount + $shipping;
        $tax = $this->includedTax($grand, $cart);

        return new CartTotals(
            subtotal: $subtotal,
            discount: $discount,
            shipping: $shipping,
            tax: $tax,
            grand: $grand,
            freeShipping: $freeShipping,
            couponCode: $coupon['coupon']?->code,
            couponError: $coupon['error'],
            installments: $this->installments($grand),
        );
    }

    public function mergeOnLogin(Customer $customer): void
    {
        $guest = $this->current();

        $existing = Cart::query()
            ->where('customer_id', $customer->id)
            ->when($guest, fn ($query) => $query->where('id', '!=', $guest->id))
            ->latest('last_activity_at')
            ->first();

        if ($guest === null) {
            if ($existing !== null) {
                $this->queueCookie($existing->token);
            }

            return;
        }

        $guest->update(['customer_id' => $customer->id]);

        if ($existing === null || $existing->id === $guest->id) {
            $this->reprice($guest, $customer);
            $this->touch($guest);

            return;
        }

        foreach ($existing->items()->with('product')->get() as $item) {
            try {
                $this->add($item->product_id, $item->quantity, $item->product_variation_id);
            } catch (CartException) {
                continue;
            }
        }

        $existing->delete();
        $guest = $guest->fresh() ?? $guest;
        $this->reprice($guest, $customer);
        $this->touch($guest);
    }

    public function clear(): void
    {
        $cart = $this->current();

        if ($cart === null) {
            return;
        }

        $cart->items()->delete();
        $cart->update(['coupon_code' => null]);
        $this->touch($cart);
    }

    public function attachCustomer(?Customer $customer): void
    {
        $cart = $this->current();

        if ($cart === null || $customer === null) {
            return;
        }

        $cart->update(['customer_id' => $customer->id]);
    }

    private function remember(): Cart
    {
        $cart = $this->current();

        if ($cart !== null) {
            return $cart;
        }

        $token = Str::random(48);
        $this->queueCookie($token);

        $cart = Cart::query()->create([
            'token' => $token,
            'customer_id' => $this->customer()?->id,
            'last_activity_at' => now(),
        ]);

        $cart->setRelation('items', collect());

        return $cart;
    }

    private function require(): Cart
    {
        $cart = $this->current();

        if ($cart === null) {
            throw new CartException('Sepetiniz boş.');
        }

        return $cart;
    }

    private function token(): ?string
    {
        $name = (string) config('kosar.checkout.cart_cookie');
        $fromCookie = $this->request->cookie($name);
        $fromSession = $this->request->session()->get('cart_token');

        if (is_string($fromCookie) && $fromCookie !== '') {
            return $fromCookie;
        }

        return is_string($fromSession) && $fromSession !== '' ? $fromSession : null;
    }

    private function queueCookie(string $token): void
    {
        $this->request->session()->put('cart_token', $token);

        Cookie::queue(
            Cookie::make(
                (string) config('kosar.checkout.cart_cookie'),
                $token,
                (int) config('kosar.checkout.cart_cookie_minutes', 60 * 24 * 30),
                '/',
                null,
                false,
                true,
                false,
                'lax',
            ),
        );
    }

    private function touch(Cart $cart): void
    {
        $cart->forceFill(['last_activity_at' => now()])->save();
    }

    private function customer(): ?Customer
    {
        $user = $this->request->user('customer');

        return $user instanceof Customer ? $user : null;
    }

    private function assertStock(Product $product, int $quantity, ?int $variationId): void
    {
        if ($this->stock->canFulfill($product, $quantity, $variationId)) {
            return;
        }

        $available = $this->stock->available($product, $variationId);

        throw new CartException(
            $available === 0
                ? 'Bu ürün stokta yok.'
                : "Bu üründen en fazla {$available} adet ekleyebilirsiniz.",
        );
    }

    /**
     * Sepet satırlarını müşterinin güncel (bayi) fiyatıyla yeniden hesaplar.
     * Girişte ve sipariş oluşturulmadan hemen önce çağrılır.
     */
    public function reprice(Cart $cart, ?Customer $customer = null): Cart
    {
        $customer ??= $cart->customer ?? $this->customer();
        $cart->loadMissing(['items.product', 'items.variation']);

        foreach ($cart->items as $item) {
            if ($item->product === null) {
                continue;
            }

            $price = $this->pricing->unitPrice($item->product, $item->variation, $customer);

            if ($price !== null && abs($price - (float) $item->unit_price) > 0.001) {
                $item->update(['unit_price' => $price]);
            }
        }

        return $cart;
    }

    private function unitPrice(Product $product, ?int $variationId): float
    {
        $variation = $variationId !== null ? ProductVariation::query()->find($variationId) : null;

        $price = $this->pricing->unitPrice($product, $variation, $this->customer());

        if ($price === null) {
            throw new CartException('Ürünün fiyatı yok.');
        }

        return $price;
    }

    private function qualifiesForFreeShipping(Cart $cart, bool $couponGrants): bool
    {
        if ($couponGrants) {
            return true;
        }

        if (! config('kosar.shipping.free_shipping_enabled')) {
            return false;
        }

        $min = (float) config('kosar.shipping.free_shipping_min_total', 0);

        if ($cart->subtotal() >= $min) {
            return true;
        }

        return $cart->items->every(function (CartItem $item): bool {
            return (bool) $item->product?->free_shipping;
        });
    }

    private function includedTax(float $grand, Cart $cart): float
    {
        if (! config('kosar.checkout.vat_included', true) || $grand <= 0) {
            return 0.0;
        }

        $rate = (float) ($cart->items->first()?->product?->tax_rate ?? 20);

        return round($grand * $rate / (100 + $rate), 2);
    }

    private function installments(float $grand): ?int
    {
        if ($grand < (float) config('kosar.installments.min_total')) {
            return null;
        }

        $count = null;

        foreach (config('kosar.installments.tiers') as $tier) {
            if ($grand >= $tier['min']) {
                $count = $tier['count'];
            }
        }

        return $count;
    }
}
