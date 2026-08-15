<?php

declare(strict_types=1);

namespace App\Support\Storefront;

final class WhatsApp
{
    public static function url(?string $message = null): ?string
    {
        $number = preg_replace('/\D+/', '', (string) config('kosar.site.whatsapp_number'));

        if ($number === null || $number === '') {
            return null;
        }

        $url = 'https://wa.me/'.$number;

        if ($message !== null && $message !== '') {
            $url .= '?text='.rawurlencode($message);
        }

        return $url;
    }
}
