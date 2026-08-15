<?php

declare(strict_types=1);

namespace App\Services\Shipping;

final class TrackingUrl
{
    public static function for(string $carrier, string $trackingNumber, ?string $explicit = null): ?string
    {
        if (is_string($explicit) && $explicit !== '') {
            return $explicit;
        }

        if ($trackingNumber === '') {
            return null;
        }

        $code = rawurlencode($trackingNumber);

        return match ($carrier) {
            'yurtici' => 'https://www.yurticikargo.com/tr/online-servisler/gonderi-sorgula?code='.$code,
            'mng' => 'https://kargotakip.mngkargo.com.tr/?takipNo='.$code,
            'aras' => 'https://kargotakip.araskargo.com.tr/mainpage.aspx?code='.$code,
            'ptt' => 'https://gonderitakip.ptt.gov.tr/Track/Verify?q='.$code,
            'surat' => 'https://www.suratkargo.com.tr/KargoTakip/?kargotakipno='.$code,
            default => null,
        };
    }
}
