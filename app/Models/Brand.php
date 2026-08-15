<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\HasSeoMeta;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'slug', 'description', 'logo_media_id', 'position', 'legacy_term_id'])]
class Brand extends Model
{
    use HasFactory, HasSeoMeta;

    /**
     * @return HasMany<Product, $this>
     */
    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    /**
     * @return BelongsTo<Media, $this>
     */
    public function logo(): BelongsTo
    {
        return $this->belongsTo(Media::class, 'logo_media_id');
    }

    /**
     * @return HasMany<MarketplaceBrandMap, $this>
     */
    public function marketplaceMaps(): HasMany
    {
        return $this->hasMany(MarketplaceBrandMap::class);
    }
}
