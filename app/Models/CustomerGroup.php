<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

#[Fillable(['name', 'slug', 'description', 'badge_color', 'discount_rate', 'is_active', 'position'])]
class CustomerGroup extends Model
{
    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'position' => 'integer',
            'discount_rate' => 'decimal:2',
        ];
    }

    /**
     * @return BelongsToMany<Customer, $this>
     */
    public function customers(): BelongsToMany
    {
        return $this->belongsToMany(Customer::class);
    }

    /**
     * @return HasMany<CustomerGroupPrice, $this>
     */
    public function prices(): HasMany
    {
        return $this->hasMany(CustomerGroupPrice::class);
    }

    public function badgeClasses(): string
    {
        return match ($this->badge_color) {
            'emerald' => 'bg-emerald-100 text-emerald-800',
            'amber' => 'bg-amber-100 text-amber-800',
            'blue' => 'bg-blue-100 text-blue-800',
            'red' => 'bg-red-100 text-red-700',
            default => 'bg-ink-100 text-ink-700',
        };
    }

    public static function ensureDefaults(): void
    {
        if (self::query()->exists()) {
            return;
        }

        foreach ([
            ['name' => 'Genel', 'slug' => 'genel', 'description' => 'Standart perakende müşteriler', 'badge_color' => 'ink', 'position' => 10],
            ['name' => 'VIP', 'slug' => 'vip', 'description' => 'Yüksek LTV / öncelikli müşteriler', 'badge_color' => 'amber', 'position' => 20],
            ['name' => 'B2B', 'slug' => 'b2b', 'description' => 'Kurumsal / toptan alıcılar', 'badge_color' => 'blue', 'position' => 30],
        ] as $row) {
            self::query()->create($row + ['is_active' => true]);
        }
    }

    public static function makeSlug(string $name, ?int $ignoreId = null): string
    {
        $base = Str::slug($name) ?: 'grup';
        $slug = $base;
        $i = 2;

        while (self::query()
            ->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))
            ->where('slug', $slug)
            ->exists()) {
            $slug = $base.'-'.$i;
            $i++;
        }

        return $slug;
    }
}
