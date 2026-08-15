<?php

declare(strict_types=1);

namespace App\Services\Payments;

use App\Models\Payment;

final readonly class PaymentSession
{
    public function __construct(
        public Payment $payment,
        public string $gateway,
        public string $merchantOid,
        public bool $wasDryRun,
        public ?string $token = null,
        public ?string $iframeUrl = null,
    ) {}
}
