<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Product;
use App\Models\User;
use App\Support\Auth\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CampaignManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_campaigns_index_groups_sale_windows(): void
    {
        $user = User::factory()->superAdmin()->create();
        $active = Product::factory()->priced(1000)->onSale(800)->create(['name' => 'Aktif vantilatör']);
        $scheduled = Product::factory()->priced(1000)->onSale(700)->create([
            'name' => 'Yarın başlayacak',
            'sale_starts_at' => now()->addDay(),
        ]);
        $expired = Product::factory()->priced(1000)->onSale(600)->create([
            'name' => 'Süresi dolmuş',
            'sale_ends_at' => now()->subDay(),
        ]);
        Product::factory()->create(['name' => 'İndirimsiz ürün', 'is_featured' => true]);

        $this->actingAs($user)
            ->get(route('admin.campaigns.index'))
            ->assertOk()
            ->assertSee('Aktif vantilatör', false)
            ->assertDontSee('Yarın başlayacak', false)
            ->assertDontSee('Süresi dolmuş', false);

        $this->actingAs($user)
            ->get(route('admin.campaigns.index', ['tab' => 'scheduled']))
            ->assertOk()
            ->assertSee('Yarın başlayacak', false)
            ->assertDontSee('Aktif vantilatör', false);

        $this->actingAs($user)
            ->get(route('admin.campaigns.index', ['tab' => 'expired']))
            ->assertOk()
            ->assertSee('Süresi dolmuş', false);

        $this->actingAs($user)
            ->get(route('admin.campaigns.index', ['tab' => 'featured']))
            ->assertOk()
            ->assertSee('İndirimsiz ürün', false)
            ->assertDontSee($active->name, false)
            ->assertDontSee($scheduled->name, false)
            ->assertDontSee($expired->name, false);
    }

    public function test_a_percent_discount_is_applied_to_selected_products(): void
    {
        $user = User::factory()->superAdmin()->create();
        $product = Product::factory()->priced(1000)->create(['name' => 'Ayaklı vantilatör']);
        $skipped = Product::factory()->variable()->create(['name' => 'Varyasyonlu ürün']);

        $this->actingAs($user)
            ->post(route('admin.campaigns.apply'), [
                'product_ids' => [$product->id, $skipped->id],
                'percent' => 10,
                'sale_starts_at' => now()->toDateTimeString(),
                'sale_ends_at' => now()->addWeek()->toDateTimeString(),
            ])
            ->assertRedirect();

        $product->refresh();

        $this->assertSame('900.00', $product->sale_price);
        $this->assertNotNull($product->sale_starts_at);
        $this->assertNotNull($product->sale_ends_at);
        $this->assertNull($skipped->fresh()->sale_price);
        $this->assertDatabaseHas('activity_logs', ['event' => 'campaign.apply']);
    }

    public function test_ending_a_sale_clears_the_discount_window(): void
    {
        $user = User::factory()->superAdmin()->create();
        $product = Product::factory()->priced(1000)->onSale(750)->create([
            'sale_starts_at' => now()->subDay(),
            'sale_ends_at' => now()->addDay(),
        ]);

        $this->actingAs($user)
            ->post(route('admin.campaigns.end'), [
                'product_ids' => [$product->id],
            ])
            ->assertRedirect();

        $product->refresh();

        $this->assertNull($product->sale_price);
        $this->assertNull($product->sale_starts_at);
        $this->assertNull($product->sale_ends_at);
        $this->assertDatabaseHas('activity_logs', ['event' => 'campaign.end']);
    }

    public function test_featuring_a_product_toggles_the_flag(): void
    {
        $user = User::factory()->superAdmin()->create();
        $product = Product::factory()->create(['is_featured' => false]);

        $this->actingAs($user)
            ->post(route('admin.campaigns.feature', $product))
            ->assertRedirect();

        $this->assertTrue($product->fresh()->is_featured);

        $this->actingAs($user)
            ->post(route('admin.campaigns.feature', $product))
            ->assertRedirect();

        $this->assertFalse($product->fresh()->is_featured);
    }

    public function test_campaigns_require_the_campaigns_permission(): void
    {
        $user = User::factory()->withPermissions([Permissions::DASHBOARD_VIEW])->create();

        $this->actingAs($user)
            ->get(route('admin.campaigns.index'))
            ->assertForbidden();
    }
}
