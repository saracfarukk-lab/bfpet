<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'code', 'description', 'type', 'amount', 'minimum_total', 'maximum_total',
    'grants_free_shipping', 'usage_limit', 'usage_limit_per_customer',
    'is_active', 'starts_at', 'expires_at', 'restrictions', 'legacy_wp_id',
])]
class Coupon extends Model
{
    protected $attributes = [
        'type' => 'percent',
        'amount' => 0,
        'grants_free_shipping' => false,
        'used_count' => 0,
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'minimum_total' => 'decimal:2',
            'maximum_total' => 'decimal:2',
            'grants_free_shipping' => 'boolean',
            'is_active' => 'boolean',
            'restrictions' => 'array',
            'starts_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    public function isUsable(): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->starts_at !== null && $this->starts_at->isFuture()) {
            return false;
        }

        if ($this->expires_at !== null && $this->expires_at->isPast()) {
            return false;
        }

        return $this->usage_limit === null || $this->used_count < $this->usage_limit;
    }
}
