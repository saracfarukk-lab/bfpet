<?php

declare(strict_types=1);

namespace Tests\Feature\Marketplace;

use App\Enums\Marketplace;
use App\Models\MarketplaceAccount;
use App\Models\MarketplaceProduct;
use App\Models\Product;
use App\Models\User;
use App\Support\Auth\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MarketplaceAdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_credentials_never_appear_in_html(): void
    {
        $user = User::factory()->superAdmin()->create();
        $secret = 'super-secret-TOKEN-xy99';

        $this->actingAs($user)->get(route('admin.marketplace.index'))->assertOk();

        $account = MarketplaceAccount::query()->where('marketplace', Marketplace::Trendyol)->firstOrFail();
        $account->update([
            'credentials' => [
                'supplier_id' => '12345',
                'api_key' => $secret,
                'api_secret' => 'another-secret-value',
            ],
        ]);

        $this->actingAs($user)
            ->get(route('admin.marketplace.edit', $account))
            ->assertOk()
            ->assertDontSee($secret, false)
            ->assertDontSee('another-secret-value', false)
            ->assertSee('xy99', false)
            ->assertSee('Kayıtlı', false);
    }

    public function test_empty_credential_fields_do_not_wipe_existing_secrets(): void
    {
        $user = User::factory()->superAdmin()->create();
        MarketplaceAccount::ensureCatalog();
        $account = MarketplaceAccount::query()->where('marketplace', Marketplace::Trendyol)->firstOrFail();
        $account->update([
            'credentials' => [
                'supplier_id' => '12345',
                'api_key' => 'keep-this-key',
                'api_secret' => 'keep-this-secret',
            ],
        ]);

        $this->actingAs($user)
            ->put(route('admin.marketplace.update', $account), [
                'label' => 'Trendyol Mağaza',
                'price_markup' => 12,
                'price_markup_type' => 'percent',
                'vat_rate' => 20,
                'is_active' => 1,
                'credentials' => [
                    'supplier_id' => '',
                    'api_key' => '',
                    'api_secret' => '',
                ],
            ])
            ->assertRedirect(route('admin.marketplace.index'));

        $fresh = $account->fresh();
        $this->assertSame('keep-this-key', $fresh?->credential('api_key'));
        $this->assertSame('keep-this-secret', $fresh?->credential('api_secret'));
    }

    public function test_products_can_be_mapped_from_the_panel(): void
    {
        Http::fake();
        $user = User::factory()->superAdmin()->create();
        $product = Product::factory()->create();
        MarketplaceAccount::ensureCatalog();

        $this->actingAs($user)
            ->post(route('admin.marketplace.products.store'), [
                'product_id' => $product->id,
                'marketplace' => Marketplace::N11->value,
            ])
            ->assertRedirect();

        $this->actingAs($user)
            ->get(route('admin.marketplace.products'))
            ->assertOk()
            ->assertSee($product->sku, false);
        Http::assertNothingSent();
    }

    public function test_viewers_cannot_push_and_editors_cannot_open_the_module(): void
    {
        $viewer = User::factory()->withPermissions([
            Permissions::DASHBOARD_VIEW,
            Permissions::MARKETPLACE_VIEW,
        ])->create();
        $editor = User::factory()->withPermissions([
            Permissions::DASHBOARD_VIEW,
            Permissions::CONTENT_PAGES,
        ])->create();

        MarketplaceAccount::ensureCatalog();
        $account = MarketplaceAccount::query()->where('marketplace', Marketplace::N11)->firstOrFail();

        $this->actingAs($viewer)->get(route('admin.marketplace.index'))->assertOk();
        $this->actingAs($viewer)
            ->put(route('admin.marketplace.update', $account), [
                'label' => 'N11',
                'price_markup' => 0,
                'price_markup_type' => 'percent',
                'vat_rate' => 20,
            ])
            ->assertForbidden();

        $this->actingAs($editor)->get(route('admin.marketplace.index'))->assertForbidden();
    }

    public function test_dashboard_links_to_marketplace_module(): void
    {
        $user = User::factory()->superAdmin()->create();

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee(route('admin.marketplace.index'), false)
            ->assertSee('Pazaryerleri', false);
    }

    public function test_marketplace_health_and_queue_resolve(): void
    {
        $user = User::factory()->superAdmin()->create();
        MarketplaceAccount::ensureCatalog();

        $product = Product::factory()->create();
        MarketplaceProduct::query()->create([
            'product_id' => $product->id,
            'marketplace' => Marketplace::Trendyol,
            'status' => \App\Enums\SyncStatus::Error,
            'error_message' => 'Health test error',
            'retry_count' => 1,
        ]);

        $this->actingAs($user)
            ->get(route('admin.marketplace.index'))
            ->assertOk()
            ->assertSee('Sync hata', false)
            ->assertSee('Eşleşmemiş ürün', false)
            ->assertSee('Gönderime hazır', false)
            ->assertSee('Kanal sağlığı', false)
            ->assertSee('Kuyruk', false);

        $this->actingAs($user)
            ->get(route('admin.marketplace.queue', ['status' => 'error']))
            ->assertOk()
            ->assertSee('Sync kuyruğu', false)
            ->assertSee('Health test error', false)
            ->assertSee($product->name, false);

        Http::fake();

        $this->actingAs($user)
            ->post(route('admin.marketplace.queue.resolve'), ['limit' => 50])
            ->assertRedirect();
    }

    public function test_product_edit_shows_marketplace_status_card(): void
    {
        $user = User::factory()->superAdmin()->create();
        $product = Product::factory()->create(['name' => 'Pazar Form Ürünü']);

        MarketplaceProduct::query()->create([
            'product_id' => $product->id,
            'marketplace' => Marketplace::Trendyol,
            'status' => \App\Enums\SyncStatus::Error,
            'error_message' => 'Form kartı hata metni',
        ]);

        $this->actingAs($user)
            ->get(route('admin.products.edit', $product))
            ->assertOk()
            ->assertSee('Pazaryeri durumu', false)
            ->assertSee('Trendyol', false)
            ->assertSee('Form kartı hata metni', false)
            ->assertSee('Hata', false);
    }
}
