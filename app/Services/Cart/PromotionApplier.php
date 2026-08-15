<?php

declare(strict_types=1);

namespace App\Services\Cart;

use App\Models\Product;
use App\Models\Promotion;

final class PromotionApplier
{
    /**
     * @param  list<array{product: Product, quantity: int, line_total: float}>  $lines
     * @return array{discount: float, free_shipping: bool, label: ?string}
     */
    public function autoBenefits(float $cartSubtotal, array $lines): array
    {
        $discount = 0.0;
        $freeShipping = false;
        $label = null;

        $promotions = Promotion::query()->active()->where('auto_apply', true)->get();

        foreach ($promotions as $promo) {
            if ($promo->min_cart !== null && $cartSubtotal < (float) $promo->min_cart) {
                continue;
            }

            match ($promo->type) {
                Promotion::TYPE_PERCENT => $discount += round($cartSubtotal * ((float) $promo->value / 100), 2),
                Promotion::TYPE_FIXED => $discount += min((float) $promo->value, $cartSubtotal),
                Promotion::TYPE_FREE_SHIPPING => $freeShipping = true,
                Promotion::TYPE_BUY_X_GET_Y => $discount += $this->buyXGetYDiscount(
                    $lines,
                    (int) ($promo->buy_qty ?? 0),
                    (int) ($promo->free_qty ?? 0),
                ),
                default => null,
            };

            $label = $promo->name;
        }

        return [
            'discount' => round(min($discount, $cartSubtotal), 2),
            'free_shipping' => $freeShipping,
            'label' => $label,
        ];
    }

    /**
     * @param  list<array{product: Product, quantity: int, line_total: float}>  $lines
     */
    private function buyXGetYDiscount(array $lines, int $buyQty, int $freeQty): float
    {
        if ($buyQty < 1 || $freeQty < 1) {
            return 0;
        }

        $groupSize = $buyQty + $freeQty;
        $units = [];

        foreach ($lines as $line) {
            $unit = $line['quantity'] > 0
                ? round($line['line_total'] / $line['quantity'], 2)
                : 0.0;

            for ($i = 0; $i < $line['quantity']; $i++) {
                $units[] = $unit;
            }
        }

        if (count($units) < $groupSize) {
            return 0;
        }

        rsort($units);
        $freeCount = intdiv(count($units), $groupSize) * $freeQty;
        $freeUnits = array_slice($units, -$freeCount);

        return round(array_sum($freeUnits), 2);
    }
}
