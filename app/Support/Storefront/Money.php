<?php

declare(strict_types=1);

namespace App\Support\Storefront;

final class Money
{
    public static function format(null|float|int|string $amount): string
    {
        if ($amount === null || $amount === '') {
            return '';
        }

        return number_format((float) $amount, 2, ',', '.').' '.config('kosar.site.currency_symbol');
    }
}
