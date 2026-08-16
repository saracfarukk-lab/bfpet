<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;
use App\Support\Safety\LiveWriteGuard;

/**
 * PayNKolay VPOS (WP paynkolay-woocommerce ile aynı form imzası).
 * Canlı HTTP yalnızca KOSAR_ALLOW_PAYMENT_LIVE açıkken; kapalıyken dry-run + simülasyon.
 */
class NkolayClient
{
    public function __construct(
        private readonly LiveWriteGuard $guard,
        private readonly PaymentCredentials $credentials,
    ) {}

    public function start(Order $order, Payment $payment): PaymentSession
    {
        $clientRef = $payment->provider_reference ?: $this->newClientRef($order);
        $amount = $this->formatAmount($order->grand_total);
        $successUrl = url('/odeme/nkolay/bildirim');
        // CSRF muaf fail endpoint (N Kolay POST dönebilir).
        $failUrl = url('/odeme/nkolay/hata/'.$order->number.'/');
        $rnd = now('Europe/Istanbul')->format('d.m.Y H:i:s');
        $sx = $this->credentials->nkolaySx() ?: (string) config('kosar.payments.nkolay.sx');
        $secret = $this->credentials->nkolaySecret();
        $hashData = $this->requestHash($sx, $clientRef, $amount, $successUrl, $failUrl, $rnd, $secret);
        $action = $this->vposUrl();

        $fields = [
            'sx' => $sx,
            'successUrl' => $successUrl,
            'failUrl' => $failUrl,
            'amount' => $amount,
            'clientRefCode' => $clientRef,
            'productId' => '',
            'use3D' => 'true',
            'rnd' => $rnd,
            'detail' => 'false',
            'transactionType' => 'sales',
            'hashData' => $hashData,
            'ECOMM_PLATFORM' => 'Laravel',
        ];

        $result = $this->guard->run(
            LiveWriteGuard::CHANNEL_PAYMENT,
            'nkolay.vpos',
            function () use ($action, $fields, $clientRef): array {
                return [
                    'token' => $clientRef,
                    'was_dry_run' => false,
                    'form_action' => $action,
                    'form_fields' => $fields,
                ];
            },
            fn (): array => [
                'token' => 'dry-run-nkolay-'.$payment->id,
                'was_dry_run' => true,
                'form_action' => null,
                'form_fields' => null,
            ],
            ['order' => $order->number, 'ref' => $clientRef],
        );

        $payment->update([
            'provider_reference' => $clientRef,
            'request_payload' => [
                'clientRefCode' => $clientRef,
                'amount' => $amount,
                'successUrl' => $successUrl,
                'failUrl' => $failUrl,
                'rnd' => $rnd,
                'test_mode' => (bool) config('kosar.payments.nkolay.test_mode'),
            ],
            'response_payload' => [
                'was_dry_run' => $result['was_dry_run'],
                'form_action' => $result['form_action'] ?? null,
            ],
            'was_dry_run' => (bool) $result['was_dry_run'],
        ]);

        return new PaymentSession(
            payment: $payment->fresh() ?? $payment,
            gateway: 'nkolay',
            merchantOid: $clientRef,
            wasDryRun: (bool) $result['was_dry_run'],
            token: (string) $result['token'],
            formAction: $result['form_action'] ?? null,
            formFields: $result['form_fields'] ?? null,
        );
    }

    public function newClientRef(Order $order): string
    {
        return 'Laravel|'.$order->id.'|Kosar|'.uniqid('', true);
    }

    public function newOid(Order $order): string
    {
        return $this->newClientRef($order);
    }

    public function parseOrderId(string $reference): ?int
    {
        if (preg_match('/^Laravel\|(\d+)\|/', $reference, $match) === 1) {
            return (int) $match[1];
        }

        $separator = (string) config('kosar.payments.nkolay.oid_separator');
        $parts = explode($separator, $reference, 2);

        if (count($parts) === 2 && ctype_digit($parts[1])) {
            return (int) $parts[1];
        }

        return null;
    }

    public function formatAmount(float|string $total): string
    {
        $value = number_format((float) $total, 2, '.', '');
        $parts = explode('.', $value);

        if (! isset($parts[1])) {
            return $value.'.00';
        }

        if (strlen($parts[1]) === 1) {
            return $value.'0';
        }

        return $value;
    }

    public function vposUrl(): string
    {
        return (bool) config('kosar.payments.nkolay.test_mode')
            ? (string) config('kosar.payments.nkolay.test_vpos_url')
            : (string) config('kosar.payments.nkolay.live_vpos_url');
    }

    public function requestHash(
        string $sx,
        string $clientRef,
        string $amount,
        string $successUrl,
        string $failUrl,
        string $rnd,
        string $secret,
    ): string {
        return base64_encode(pack('H*', sha1($sx.$clientRef.$amount.$successUrl.$failUrl.$rnd.$secret)));
    }

    public function callbackHashIsValid(
        string $merchantNo,
        string $referenceCode,
        string $authCode,
        string $responseCode,
        string $use3d,
        string $rnd,
        string $installment,
        string $authAmount,
        string $hashData,
    ): bool {
        $secret = $this->credentials->nkolaySecret();
        $expected = base64_encode(pack(
            'H*',
            sha1($merchantNo.$referenceCode.$authCode.$responseCode.$use3d.$rnd.$installment.$authAmount.$secret),
        ));

        return $hashData !== '' && hash_equals($expected, $hashData);
    }

    /** Dry-run simülasyonu için yerel imza. */
    public function sign(string $reference, string $status, string $totalAmount): string
    {
        return hash('sha512', $reference.$status.$totalAmount.$this->credentials->nkolaySecret());
    }

    public function signatureIsValid(string $reference, string $status, string $totalAmount, string $hash): bool
    {
        $expected = $this->sign($reference, $status, $totalAmount);

        return $expected !== '' && hash_equals($expected, $hash);
    }

    /**
     * @return array{success: bool, reference: string, amount_kurus: string, hash: string, valid: bool}
     */
    public function parseCallback(array $payload): array
    {
        $clientRef = (string) ($payload['CLIENT_REFERENCE_CODE'] ?? $payload['clientRefCode'] ?? '');
        $responseCode = (string) ($payload['RESPONSE_CODE'] ?? '');
        $authCode = (string) ($payload['AUTH_CODE'] ?? '');
        $authAmount = (string) ($payload['AUTHORIZATION_AMOUNT'] ?? $payload['amount'] ?? '');
        $hashData = (string) ($payload['hashData'] ?? '');

        $valid = $this->callbackHashIsValid(
            (string) ($payload['MERCHANT_NO'] ?? ''),
            (string) ($payload['REFERENCE_CODE'] ?? ''),
            $authCode,
            $responseCode,
            (string) ($payload['USE_3D'] ?? ''),
            (string) ($payload['RND'] ?? ''),
            (string) ($payload['INSTALLMENT'] ?? ''),
            $authAmount,
            $hashData,
        );

        $success = $responseCode === '2' && $authCode !== '';
        $kurus = (string) (int) round(((float) str_replace(',', '.', $authAmount)) * 100);

        return [
            'success' => $success,
            'reference' => $clientRef,
            'amount_kurus' => $kurus,
            'hash' => $hashData,
            'valid' => $valid,
        ];
    }
}
