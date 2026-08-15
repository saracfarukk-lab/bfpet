<?php

declare(strict_types=1);

namespace App\Services\Cart;

final class CartTotals
{
    public function __construct(
        public readonly float $subtotal,
        public readonly float $discount,
        public readonly float $shipping,
        public readonly float $tax,
        public readonly float $grand,
        public readonly bool $freeShipping,
        public readonly ?string $couponCode,
        public readonly ?string $couponError,
        public readonly ?int $installments,
    ) {}

    public function isEmpty(): bool
    {
        return $this->subtotal <= 0;
    }
}
