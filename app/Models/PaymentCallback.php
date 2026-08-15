<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Odeme saglayici bildirimlerinin tekrar islenmesini engeller.
 * (gateway, reference, signature) ucusu benzersizdir; ayni bildirim ikinci
 * kez geldiginde kayit olusturulamaz ve siparis iki kez odenmis sayilmaz.
 */
#[Fillable([
    'gateway', 'reference', 'signature', 'signature_valid',
    'payload', 'ip_address', 'result', 'processed_at',
])]
class PaymentCallback extends Model
{
    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'signature_valid' => 'boolean',
            'processed_at' => 'datetime',
        ];
    }

    public static function alreadyProcessed(string $gateway, string $reference, ?string $signature): bool
    {
        return self::query()
            ->where('gateway', $gateway)
            ->where('reference', $reference)
            ->where('signature', $signature)
            ->whereNotNull('processed_at')
            ->exists();
    }
}
