<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable([
    'product_id', 'attribute_id', 'custom_name', 'custom_values',
    'is_visible', 'is_variation', 'position',
])]
class ProductAttribute extends Model
{
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'custom_values' => 'array',
            'is_visible' => 'boolean',
            'is_variation' => 'boolean',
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
     * @return BelongsTo<Attribute, $this>
     */
    public function attribute(): BelongsTo
    {
        return $this->belongsTo(Attribute::class);
    }

    /**
     * @return BelongsToMany<AttributeValue, $this>
     */
    public function values(): BelongsToMany
    {
        return $this->belongsToMany(AttributeValue::class);
    }

    public function displayName(): string
    {
        if ($this->attribute_id === null) {
            return (string) $this->custom_name;
        }

        return (string) $this->loadMissing('attribute')->attribute?->name;
    }

    /**
     * @return list<string>
     */
    public function displayValues(): array
    {
        if ($this->attribute_id === null) {
            return array_values($this->custom_values ?? []);
        }

        return $this->loadMissing('values')->values->pluck('value')->all();
    }
}
