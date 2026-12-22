<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'number', 'customer_id', 'status', 'currency', 'items_subtotal', 'discount_total',
    'shipping_total', 'tax_total', 'grand_total', 'coupon_code', 'payment_method',
    'payment_method_title', 'installment_count', 'paid_at', 'payment_reminder_sent_at', 'shipping_method',
    'shipping_method_title', 'is_free_shipping', 'billing_address', 'shipping_address',
    'is_corporate', 'company_title', 'tax_office', 'tax_number', 'invoice_address',
    'customer_note', 'created_via', 'ip_address', 'user_agent', 'legacy_wp_id', 'placed_at',
    'created_by_user_id', 'client_token',
])]
class Order extends Model
{
    use HasFactory, SoftDeletes;

    protected $attributes = [
        'status' => 'pending',
        'currency' => 'TRY',
        'items_subtotal' => 0,
        'discount_total' => 0,
        'shipping_total' => 0,
        'tax_total' => 0,
        'grand_total' => 0,
        'is_free_shipping' => false,
        'is_corporate' => false,
        'created_via' => 'checkout',
    ];

    protected function casts(): array
    {
        return [
            'status' => OrderStatus::class,
            'billing_address' => 'array',
            'shipping_address' => 'array',
            'is_corporate' => 'boolean',
            'is_free_shipping' => 'boolean',
            'items_subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'shipping_total' => 'decimal:2',
            'tax_total' => 'decimal:2',
            'grand_total' => 'decimal:2',
            'paid_at' => 'datetime',
            'payment_reminder_sent_at' => 'datetime',
            'placed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Customer, $this>
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Siparişi müşteri adına giren personel (saha siparişi).
     *
     * @return BelongsTo<User, $this>
     */
    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by_user_id');
    }

    /**
     * @return HasMany<OrderItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * @return HasMany<OrderStatusHistory, $this>
     */
    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->latest();
    }

    /**
     * @return HasMany<OrderNote, $this>
     */
    public function notes(): HasMany
    {
        return $this->hasMany(OrderNote::class)->latest();
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    /**
     * @return HasMany<OrderReturn, $this>
     */
    public function returns(): HasMany
    {
        return $this->hasMany(OrderReturn::class);
    }

    /**
     * @return HasMany<Shipment, $this>
     */
    public function shipments(): HasMany
    {
        return $this->hasMany(Shipment::class);
    }

    /**
     * @return HasOne<MarketplaceOrder, $this>
     */
    public function marketplaceOrder(): HasOne
    {
        return $this->hasOne(MarketplaceOrder::class);
    }

    public function isPaid(): bool
    {
        return $this->paid_at !== null;
    }

    public function channelLabel(): string
    {
        return match ((string) $this->created_via) {
            'admin' => 'Panel',
            'field' => 'Saha',
            'marketplace' => 'Pazaryeri',
            'import' => 'Import',
            'checkout' => 'Mağaza',
            default => filled($this->created_via) ? (string) $this->created_via : 'Mağaza',
        };
    }

    public function customerName(): string
    {
        $billing = $this->billing_address ?? [];

        $name = trim(($billing['first_name'] ?? '').' '.($billing['last_name'] ?? ''));

        if ($name !== '') {
            return $name;
        }

        return $this->loadMissing('customer')->customer?->fullName() ?: '—';
    }

    public static function nextNumber(): string
    {
        $last = static::query()->withTrashed()->orderByDesc('id')->value('number');
        $digits = (int) preg_replace('/\D/', '', (string) $last);

        $candidate = max($digits + 1, 100001);

        while (static::query()->withTrashed()->where('number', (string) $candidate)->exists()) {
            $candidate++;
        }

        return (string) $candidate;
    }
}
