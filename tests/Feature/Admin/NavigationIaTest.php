<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use App\Models\User;
use App\Support\Admin\Navigation;
use App\Support\Auth\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NavigationIaTest extends TestCase
{
    use RefreshDatabase;

    public function test_navigation_uses_audit_ia_groups(): void
    {
        $user = User::factory()->superAdmin()->create();
        $nav = app(Navigation::class)->for($user);

        $this->assertSame([
            'Genel',
            'Katalog',
            'Satış',
            'Müşteriler',
            'Pazarlama',
            'Kanallar',
            'İçerik',
            'Raporlar',
            'SEO',
            'Sistem',
        ], array_keys($nav));

        $this->assertTrue(collect($nav['Pazarlama'])->contains(fn ($i) => $i->routeName === 'admin.campaigns.index'));
        $this->assertTrue(collect($nav['Raporlar'])->contains(fn ($i) => $i->routeName === 'admin.reports.sales'));
        $this->assertTrue(collect($nav['Raporlar'])->contains(fn ($i) => $i->routeName === 'admin.analytics.abandoned-carts'));
        $this->assertTrue(collect($nav['Katalog'])->contains(fn ($i) => $i->routeName === 'admin.products.import'));
        $this->assertFalse(collect($nav['Satış'])->contains(fn ($i) => $i->routeName === 'admin.campaigns.index'));
    }

    public function test_abandoned_carts_appear_in_inbox_and_nav_badge(): void
    {
        $user = User::factory()->superAdmin()->create();
        $product = Product::factory()->create();
        $cart = Cart::query()->create([
            'token' => 'nav-test-token',
            'last_activity_at' => now()->subHours(5),
        ]);
        CartItem::query()->create([
            'cart_id' => $cart->id,
            'product_id' => $product->id,
            'quantity' => 1,
            'unit_price' => 10,
        ]);

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Terk edilen sepet', false)
            ->assertSee('Raporlar', false);
    }
}
