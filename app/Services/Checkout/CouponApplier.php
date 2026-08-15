<?php

declare(strict_types=1);

namespace App\Services\Checkout;

use App\Models\Coupon;
use App\Models\Customer;
use App\Models\Order;

class CouponApplier
{
    /**
     * @return array{discount: float, free_shipping: bool, error: ?string, coupon: ?Coupon}
     */
    public function evaluate(?string $code, float $subtotal, ?Customer $customer = null): array
    {
        $code = strtoupper(trim((string) $code));

        if ($code === '') {
            return ['discount' => 0.0, 'free_shipping' => false, 'error' => null, 'coupon' => null];
        }

        $coupon = Coupon::query()->whereRaw('upper(code) = ?', [$code])->first();

        if ($coupon === null || ! $coupon->isUsable()) {
            return ['discount' => 0.0, 'free_shipping' => false, 'error' => 'Bu kupon geçerli değil.', 'coupon' => null];
        }

        if ($coupon->minimum_total !== null && $subtotal < (float) $coupon->minimum_total) {
            return ['discount' => 0.0, 'free_shipping' => false, 'error' => 'Sepet tutarı kupon için yetersiz.', 'coupon' => $coupon];
        }

        if ($coupon->maximum_total !== null && $subtotal > (float) $coupon->maximum_total) {
            return ['discount' => 0.0, 'free_shipping' => false, 'error' => 'Sepet tutarı kupon üst sınırını aşıyor.', 'coupon' => $coupon];
        }

        if ($customer !== null && $coupon->usage_limit_per_customer !== null) {
            $used = Order::query()
                ->where('customer_id', $customer->id)
                ->where('coupon_code', $coupon->code)
                ->whereNotIn('status', ['cancelled', 'failed'])
                ->count();

            if ($used >= $coupon->usage_limit_per_customer) {
                return ['discount' => 0.0, 'free_shipping' => false, 'error' => 'Bu kuponu daha fazla kullanamazsınız.', 'coupon' => $coupon];
            }
        }

        $discount = match ($coupon->type) {
            'percent' => round($subtotal * ((float) $coupon->amount) / 100, 2),
            'fixed_cart', 'fixed_product' => min((float) $coupon->amount, $subtotal),
            default => 0.0,
        };

        $freeShipping = $coupon->grants_free_shipping || $coupon->type === 'free_shipping';

        return [
            'discount' => $discount,
            'free_shipping' => $freeShipping,
            'error' => null,
            'coupon' => $coupon,
        ];
    }

    public function incrementUsage(Coupon $coupon): void
    {
        $coupon->increment('used_count');
    }
}
