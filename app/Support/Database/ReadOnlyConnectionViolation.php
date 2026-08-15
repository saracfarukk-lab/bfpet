<?php

declare(strict_types=1);

namespace App\Support\Database;

use Illuminate\Support\Str;
use RuntimeException;

class ReadOnlyConnectionViolation extends RuntimeException
{
    public static function for(string $connection, string $query): self
    {
        return new self(sprintf(
            'Salt okunur baglanti [%s] uzerinde yazma denemesi engellendi. Sorgu: %s',
            $connection,
            Str::limit(preg_replace('/\s+/', ' ', $query) ?? '', 200),
        ));
    }
}
