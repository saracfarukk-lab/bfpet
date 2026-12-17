<?php

declare(strict_types=1);

namespace App\Support\Dealer;

use App\Models\Customer;
use App\Models\CustomerGroup;
use Illuminate\Support\Facades\Auth;

/**
 * Bayi (B2B) modunun tek karar noktasi: fiyat gorme ve siparis verme
 * yalnizca aktif ve yonetici onayli musteriye aciktir.
 */
class DealerAccess
{
    public static function enabled(): bool
    {
        return (bool) config('kosar.dealer.enabled', false);
    }

    public static function current(): ?Customer
    {
        $customer = Auth::guard('customer')->user();

        return $customer instanceof Customer ? $customer : null;
    }

    public static function canSeePrices(?Customer $customer = null): bool
    {
        if (! self::enabled()) {
            return true;
        }

        $customer ??= self::current();

        return $customer !== null && $customer->is_active && $customer->isApproved();
    }

    public static function canOrder(?Customer $customer = null): bool
    {
        return self::canSeePrices($customer);
    }

    /**
     * Onaylanan musterinin eklenecegi "Bayi" grubu. Eski kurulumlardaki
     * "b2b" grubu varsa o kullanilir.
     */
    public static function dealerGroup(): CustomerGroup
    {
        $slug = (string) config('kosar.dealer.group_slug', 'bayi');

        $group = CustomerGroup::query()->where('slug', $slug)->first()
            ?? CustomerGroup::query()->where('slug', 'b2b')->first();

        if ($group !== null) {
            return $group;
        }

        return CustomerGroup::query()->create([
            'name' => (string) config('kosar.dealer.group_name', 'Bayi'),
            'slug' => $slug,
            'description' => 'Onaylı bayi hesapları',
            'badge_color' => 'blue',
            'is_active' => true,
            'position' => 30,
        ]);
    }
}
