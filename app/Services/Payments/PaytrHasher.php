<?php

declare(strict_types=1);

namespace App\Services\Payments;

/**
 * PayTR token ve callback HMAC kurallari (kaynak Woo eklentisiyle ayni).
 */
final class PaytrHasher
{
    public static function token(
        string $merchantId,
        string $userIp,
        string $merchantOid,
        string $email,
        string $paymentAmount,
        string $userBasket,
        string $noInstallment,
        string $maxInstallment,
        string $currency,
        string $testMode,
        string $merchantSalt,
        string $merchantKey,
    ): string {
        $hashStr = $merchantId.$userIp.$merchantOid.$email.$paymentAmount
            .$userBasket.$noInstallment.$maxInstallment.$currency.$testMode.$merchantSalt;

        return base64_encode(hash_hmac('sha256', $hashStr, $merchantKey, true));
    }

    public static function callback(string $merchantOid, string $merchantSalt, string $status, string $totalAmount, string $merchantKey): string
    {
        return base64_encode(hash_hmac(
            'sha256',
            $merchantOid.$merchantSalt.$status.$totalAmount,
            $merchantKey,
            true,
        ));
    }

    public static function callbackIsValid(
        string $merchantOid,
        string $merchantSalt,
        string $status,
        string $totalAmount,
        string $merchantKey,
        string $hash,
    ): bool {
        return hash_equals(self::callback($merchantOid, $merchantSalt, $status, $totalAmount, $merchantKey), $hash);
    }
}
