<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\DispatchStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'order_id', 'status', 'attempts', 'remote_id', 'payload_hash', 'payload',
    'response', 'last_error', 'was_dry_run', 'next_attempt_at', 'sent_at',
])]
class CommonPanelDispatch extends Model
{
    public const MAX_ATTEMPTS = 5;

    protected $attributes = [
        'status' => 'pending',
        'attempts' => 0,
        'was_dry_run' => false,
    ];

    protected function casts(): array
    {
        return [
            'status' => DispatchStatus::class,
            'payload' => 'array',
            'response' => 'array',
            'was_dry_run' => 'boolean',
            'attempts' => 'integer',
            'next_attempt_at' => 'datetime',
            'sent_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Order, $this>
     */
    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    /**
     * Ustel geri cekilme: 1, 2, 4, 8, 16 dakika.
     */
    public function scheduleRetry(): void
    {
        $this->next_attempt_at = now()->addMinutes(2 ** min($this->attempts, 4));
    }

    public function canRetry(): bool
    {
        return $this->attempts < self::MAX_ATTEMPTS;
    }

    /**
     * @param  Builder<self>  $query
     */
    public function scopeDue(Builder $query): void
    {
        $query->where('status', DispatchStatus::Pending)
            ->where(function (Builder $q): void {
                $q->whereNull('next_attempt_at')->orWhere('next_attempt_at', '<=', now());
            });
    }
}
