<?php

declare(strict_types=1);

namespace App\Support\Storefront;

final class WhatsApp
{
    public static function url(?string $message = null): ?string
    {
        $number = preg_replace('/\D+/', '', (string) config('kosar.site.whatsapp_number')) ?: '';

        if (str_starts_with($number, '0')) {
            $number = '90'.substr($number, 1);
        }

        if ($number === '') {
            return null;
        }

        $url = 'https://wa.me/'.$number;

        if ($message !== null && $message !== '') {
            $url .= '?text='.rawurlencode($message);
        }

        return $url;
    }
}
