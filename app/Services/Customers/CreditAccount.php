<?php

declare(strict_types=1);

namespace App\Services\Customers;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Customer;
use App\Models\Order;

/**
 * Bayi cari (acik hesap) limiti.
 *
 * Kullanilan tutar, bayinin "cari hesaba yaz" ile verdigi ve henuz tahsil
 * edilmemis (paid_at bos) siparislerinin toplamidir. Iptal / iade / basarisiz
 * siparisler sayilmaz. Admin siparisi "tahsil edildi" olarak isaretleyince
 * tutar limitten duser.
 */
class CreditAccount
{
    public function limit(Customer $customer): float
    {
        return round((float) $customer->credit_limit, 2);
    }

    public function used(Customer $customer): float
    {
        $sum = Order::query()
            ->where('customer_id', $customer->id)
            ->where('payment_method', PaymentMethod::OnAccount->value)
            ->whereNull('paid_at')
            ->whereNotIn('status', [
                OrderStatus::Cancelled->value,
                OrderStatus::Refunded->value,
                OrderStatus::Failed->value,
            ])
            ->sum('grand_total');

        return round((float) $sum, 2);
    }

    public function available(Customer $customer): float
    {
        return round(max(0, $this->limit($customer) - $this->used($customer)), 2);
    }

    public function hasAccount(Customer $customer): bool
    {
        return PaymentMethod::OnAccount->isEnabled() && $this->limit($customer) > 0;
    }

    public function canCover(Customer $customer, float $amount): bool
    {
        return $this->hasAccount($customer) && round($amount, 2) <= $this->available($customer);
    }

    /**
     * @return array{limit: float, used: float, available: float}
     */
    public function summary(Customer $customer): array
    {
        $limit = $this->limit($customer);
        $used = $this->used($customer);

        return [
            'limit' => $limit,
            'used' => $used,
            'available' => round(max(0, $limit - $used), 2),
        ];
    }
}
