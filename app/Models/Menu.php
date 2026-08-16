<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'location'])]
class Menu extends Model
{
    /** @var list<array{location: string, name: string, hint: string}> */
    public const SLOTS = [
        ['location' => 'header', 'name' => 'Üst menü', 'hint' => 'Masaüstü header + mobil çekmece'],
        ['location' => 'footer', 'name' => 'Footer menü', 'hint' => 'Alt bilgi ana link kolonu'],
        ['location' => 'footer_legal', 'name' => 'Footer yasal', 'hint' => 'Çerez / KVKK / yasal sayfalar'],
    ];

    /**
     * @return HasMany<MenuItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(MenuItem::class)->orderBy('position');
    }

    /**
     * @return HasMany<MenuItem, $this>
     */
    public function rootItems(): HasMany
    {
        return $this->items()->whereNull('parent_id');
    }

    public static function ensureSlots(): void
    {
        foreach (self::SLOTS as $slot) {
            self::query()->firstOrCreate(
                ['location' => $slot['location']],
                ['name' => $slot['name']],
            );
        }
    }

    public function slotHint(): ?string
    {
        foreach (self::SLOTS as $slot) {
            if ($slot['location'] === $this->location) {
                return $slot['hint'];
            }
        }

        return null;
    }
}
