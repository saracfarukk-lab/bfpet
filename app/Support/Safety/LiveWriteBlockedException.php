<?php

declare(strict_types=1);

namespace App\Support\Safety;

use RuntimeException;

class LiveWriteBlockedException extends RuntimeException
{
    public function __construct(
        public readonly string $channel,
        public readonly string $operation,
    ) {
        parent::__construct(sprintf(
            'Canli yazma engellendi: [%s] kanalinda "%s" islemi. Acmak icin KOSAR_ALLOW_LIVE_WRITES ve %s bayraklari birlikte true olmali.',
            $channel,
            $operation,
            LiveWriteGuard::envKeyFor($channel),
        ));
    }
}
