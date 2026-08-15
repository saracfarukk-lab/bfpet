<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Models\Order;
use App\Models\Payment;
use App\Support\Safety\LiveWriteGuard;
use Illuminate\Support\Facades\Http;

/**
 * N Kolay iskeleti. Canli API sozlesmesi dogrulanmadan HTTP atilmaz;
 * dry-run oturumu ve yerel imza ile callback test edilir.
 */
class NkolayClient
{
    public function __construct(
        private readonly LiveWriteGuard $guard,
        private readonly PaymentCredentials $credentials,
    ) {}

    public function start(Order $order, Payment $payment): PaymentSession
    {
        $oid = $payment->provider_reference ?: $this->newOid($order);

        $result = $this->guard->run(
            LiveWriteGuard::CHANNEL_PAYMENT,
            'nkolay.prepare',
            function () use ($order, $oid): array {
                Http::timeout(20)->post(
                    rtrim((string) config('kosar.payments.nkolay.api_base'), '/').'/prepare',
                    [
                        'reference' => $oid,
                        'amount' => $order->grand_total,
                        'sx' => config('kosar.payments.nkolay.sx'),
                    ],
                );

                return ['token' => $oid, 'was_dry_run' => false];
            },
            fn (): array => ['token' => 'dry-run-nkolay-'.$payment->id, 'was_dry_run' => true],
            ['order' => $order->number, 'oid' => $oid],
        );

        $payment->update([
            'provider_reference' => $oid,
            'request_payload' => ['reference' => $oid, 'amount' => $order->grand_total],
            'response_payload' => $result,
            'was_dry_run' => (bool) $result['was_dry_run'],
        ]);

        return new PaymentSession(
            payment: $payment->fresh() ?? $payment,
            gateway: 'nkolay',
            merchantOid: $oid,
            wasDryRun: (bool) $result['was_dry_run'],
            token: (string) $result['token'],
        );
    }

    public function newOid(Order $order): string
    {
        return time().(string) config('kosar.payments.nkolay.oid_separator').$order->id;
    }

    public function parseOrderId(string $reference): ?int
    {
        $separator = (string) config('kosar.payments.nkolay.oid_separator');
        $parts = explode($separator, $reference, 2);

        if (count($parts) !== 2 || ! ctype_digit($parts[1])) {
            return null;
        }

        return (int) $parts[1];
    }

    public function sign(string $reference, string $status, string $totalAmount): string
    {
        return hash('sha512', $reference.$status.$totalAmount.$this->credentials->nkolaySecret());
    }

    public function signatureIsValid(string $reference, string $status, string $totalAmount, string $hash): bool
    {
        $expected = $this->sign($reference, $status, $totalAmount);

        return $expected !== '' && hash_equals($expected, $hash);
    }
}
