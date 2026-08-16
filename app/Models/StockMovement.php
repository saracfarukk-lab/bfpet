<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;

#[Fillable([
    'product_id', 'product_variation_id', 'reason', 'quantity_change',
    'quantity_after', 'reference_type', 'reference_id', 'user_id', 'note',
])]
class StockMovement extends Model
{
    public const REASON_ORDER = 'order';

    public const REASON_MANUAL = 'manual';

    public const REASON_IMPORT = 'import';

    public const REASON_MARKETPLACE = 'marketplace';

    public const REASON_RETURN = 'return';

    protected function casts(): array
    {
        return [
            'quantity_change' => 'integer',
            'quantity_after' => 'integer',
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
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return MorphTo<Model, $this>
     */
    public function reference(): MorphTo
    {
        return $this->morphTo();
    }
}
