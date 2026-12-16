<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['customer_group_id', 'product_id', 'product_variation_id', 'variation_key', 'price'])]
class CustomerGroupPrice extends Model
{
    protected $attributes = [
        'variation_key' => 0,
    ];

    protected function casts(): array
    {
        return [
            'price' => 'decimal:2',
            'variation_key' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (self $row): void {
            $row->variation_key = (int) ($row->product_variation_id ?? 0);
        });
    }

    /**
     * @return BelongsTo<CustomerGroup, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(CustomerGroup::class, 'customer_group_id');
    }

    /**
     * @return BelongsTo<Product, $this>
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * @return BelongsTo<ProductVariation, $this>
     */
    public function variation(): BelongsTo
    {
        return $this->belongsTo(ProductVariation::class, 'product_variation_id');
    }
}
