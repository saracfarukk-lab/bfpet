<?php

declare(strict_types=1);

namespace App\Support\Auth;

use App\Models\User;

/**
 * Fiyat alanları için pricing.manage yetkisi.
 */
final class PricingAuthority
{
    /** @var list<string> */
    public const FIELDS = [
        'regular_price',
        'sale_price',
        'sale_starts_at',
        'sale_ends_at',
        'cost_price',
    ];

    public static function allows(?User $user): bool
    {
        return $user !== null && $user->hasPermission(Permissions::PRICING_MANAGE);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function withoutPriceFields(array $data): array
    {
        foreach (self::FIELDS as $field) {
            unset($data[$field]);
        }

        return $data;
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function applyToPayload(?User $user, array $data): array
    {
        return self::allows($user) ? $data : self::withoutPriceFields($data);
    }
}
