<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'order_id', 'gateway', 'status', 'amount', 'currency', 'installment_count',
    'provider_reference', 'failure_reason', 'request_payload', 'response_payload',
    'was_dry_run', 'completed_at',
])]
class Payment extends Model
{
    protected $attributes = [
        'status' => 'pending',
        'currency' => 'TRY',
        'was_dry_run' => false,
    ];

    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'amount' => 'decimal:2',
            'request_payload' => 'array',
            'response_payload' => 'array',
            'was_dry_run' => 'boolean',
            'completed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }
}
