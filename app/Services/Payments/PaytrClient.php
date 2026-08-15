<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Enums\PaymentMethod;
use App\Exceptions\PaymentException;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Seo\CanonicalUrl;
use App\Support\Safety\LiveWriteGuard;
use Illuminate\Support\Facades\Http;

class PaytrClient
{
    public function __construct(
        private readonly LiveWriteGuard $guard,
        private readonly PaymentCredentials $credentials,
    ) {}

    public function start(Order $order, Payment $payment, string $ip): PaymentSession
    {
        $oid = $payment->provider_reference ?: $this->newOid($order);
        $amount = $this->amountInKurus($order);
        $basket = $this->basket($order);
        $email = (string) ($order->billing_address['email'] ?? '');
        $testMode = config('kosar.payments.paytr.test_mode') ? '1' : '0';
        $method = PaymentMethod::tryFrom((string) $order->payment_method);

        $payload = [
            'merchant_id' => $this->credentials->paytrMerchantId(),
            'user_ip' => $ip !== '' ? $ip : '127.0.0.1',
            'merchant_oid' => $oid,
            'email' => $email,
            'payment_amount' => $amount,
            'user_basket' => $basket,
            'no_installment' => '0',
            'max_installment' => '0',
            'currency' => (string) config('kosar.payments.paytr.currency'),
            'test_mode' => $testMode,
            'user_name' => $order->customerName(),
            'user_address' => $this->addressLine($order),
            'user_phone' => (string) ($order->billing_address['phone'] ?? ''),
            'merchant_ok_url' => CanonicalUrl::absolute('/odeme/alindi/'),
            'merchant_fail_url' => CanonicalUrl::absolute('/odeme/pay/'.$order->number.'/'),
            'timeout_limit' => (string) config('kosar.payments.paytr.timeout_limit'),
            'debug_on' => $testMode,
            'lang' => 'tr',
        ];

        if ($method?->isEft()) {
            $payload['payment_type'] = 'eft';
        }

        $key = $this->credentials->paytrMerchantKey();
        $salt = $this->credentials->paytrMerchantSalt();

        if ($key !== '' && $salt !== '' && $payload['merchant_id'] !== '') {
            $payload['paytr_token'] = PaytrHasher::token(
                $payload['merchant_id'],
                $payload['user_ip'],
                $oid,
                $email,
                $amount,
                $basket,
                '0',
                '0',
                $payload['currency'],
                $testMode,
                $salt,
                $key,
            );
        }

        $result = $this->guard->run(
            LiveWriteGuard::CHANNEL_PAYMENT,
            'paytr.getToken',
            function () use ($payload): array {
                $response = Http::asForm()
                    ->timeout(20)
                    ->post((string) config('kosar.payments.paytr.get_token_url'), $payload);

                $body = $response->json() ?? [];

                if (($body['status'] ?? '') !== 'success' || empty($body['token'])) {
                    throw new PaymentException((string) ($body['reason'] ?? 'PayTR token alınamadı.'));
                }

                return [
                    'token' => (string) $body['token'],
                    'was_dry_run' => false,
                    'response' => $body,
                ];
            },
            fn (): array => [
                'token' => 'dry-run-'.$payment->id,
                'was_dry_run' => true,
                'response' => ['status' => 'success', 'token' => 'dry-run-'.$payment->id],
            ],
            ['order' => $order->number, 'oid' => $oid],
        );

        $token = (string) $result['token'];
        $wasDryRun = (bool) $result['was_dry_run'];

        $payment->update([
            'provider_reference' => $oid,
            'request_payload' => $this->redact($payload),
            'response_payload' => $result['response'] ?? [],
            'was_dry_run' => $wasDryRun,
        ]);

        return new PaymentSession(
            payment: $payment->fresh() ?? $payment,
            gateway: 'paytr',
            merchantOid: $oid,
            wasDryRun: $wasDryRun,
            token: $token,
            iframeUrl: $wasDryRun ? null : rtrim((string) config('kosar.payments.paytr.iframe_base'), '/').'/'.$token,
        );
    }

    public function newOid(Order $order): string
    {
        return time().(string) config('kosar.payments.paytr.oid_separator').$order->id;
    }

    public function parseOrderId(string $merchantOid): ?int
    {
        $separator = (string) config('kosar.payments.paytr.oid_separator');
        $parts = explode($separator, $merchantOid, 2);

        if (count($parts) !== 2 || ! ctype_digit($parts[1])) {
            return null;
        }

        return (int) $parts[1];
    }

    public function amountInKurus(Order $order): string
    {
        return (string) (int) round((float) $order->grand_total * 100);
    }

    public function basket(Order $order): string
    {
        $order->loadMissing('items');

        $rows = $order->items->map(fn ($item): array => [
            (string) $item->name,
            number_format((float) $item->unit_price, 2, '.', ''),
            (int) $item->quantity,
        ])->values()->all();

        return base64_encode((string) json_encode($rows, JSON_UNESCAPED_UNICODE));
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     */
    private function redact(array $payload): array
    {
        unset($payload['paytr_token']);

        return $payload;
    }

    private function addressLine(Order $order): string
    {
        $billing = $order->billing_address ?? [];

        return trim(implode(' ', array_filter([
            $billing['address_line_1'] ?? null,
            $billing['district'] ?? null,
            $billing['city'] ?? null,
        ])));
    }
}
