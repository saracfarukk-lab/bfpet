<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

#[Fillable(['group', 'key', 'value', 'cast', 'is_encrypted'])]
class Setting extends Model
{
    protected function casts(): array
    {
        return [
            'is_encrypted' => 'boolean',
        ];
    }

    public function typedValue(): mixed
    {
        $raw = $this->value;

        if ($raw === null) {
            return null;
        }

        if ($this->is_encrypted) {
            try {
                $raw = Crypt::decryptString($raw);
            } catch (DecryptException) {
                return null;
            }
        }

        return match ($this->cast) {
            'bool' => filter_var($raw, FILTER_VALIDATE_BOOLEAN),
            'int' => (int) $raw,
            'float' => (float) $raw,
            'array', 'json' => json_decode($raw, true),
            default => $raw,
        };
    }

    public function setTypedValue(mixed $value): void
    {
        $encoded = match ($this->cast) {
            'bool' => $value ? '1' : '0',
            'array', 'json' => json_encode($value, JSON_UNESCAPED_UNICODE),
            default => $value === null ? null : (string) $value,
        };

        $this->value = $this->is_encrypted && $encoded !== null
            ? Crypt::encryptString($encoded)
            : $encoded;
    }
}
