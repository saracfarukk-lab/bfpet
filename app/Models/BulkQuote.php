<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\QuoteStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'reference', 'product_id', 'quantity', 'name', 'company', 'phone', 'email',
    'city', 'sector', 'note', 'kvkk_accepted', 'status', 'assigned_to',
    'internal_note', 'ip_address', 'legacy_wp_id',
])]
class BulkQuote extends Model
{
    protected $attributes = [
        'status' => 'new',
        'kvkk_accepted' => false,
    ];

    protected function casts(): array
    {
        return [
            'status' => QuoteStatus::class,
            'kvkk_accepted' => 'boolean',
            'quantity' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to');
    }

    /**
     * Kaynaktaki bicim korunur: TKL-YYYYMMDD-####
     */
    public static function nextReference(): string
    {
        $prefix = config('kosar.bulk_quote.reference_prefix').'-'.now()->format('Ymd');

        $todayCount = self::query()
            ->where('reference', 'like', $prefix.'%')
            ->count();

        return sprintf('%s-%04d', $prefix, $todayCount + 1);
    }
}
