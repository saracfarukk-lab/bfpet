<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Enums\StockStatus;
use App\Enums\SyncStatus;
use App\Models\ActivityLog;
use App\Models\MarketplaceProduct;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardActionInboxTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_shows_action_inbox_and_recent_activity(): void
    {
        $user = User::factory()->superAdmin()->create();

        Order::factory()->create([
            'status' => OrderStatus::Pending,
            'placed_at' => now(),
        ]);
        Order::factory()->create([
            'status' => OrderStatus::Processing,
            'placed_at' => now(),
        ]);

        Product::factory()->create([
            'manage_stock' => true,
            'stock_quantity' => 0,
            'stock_status' => StockStatus::OutOfStock,
            'low_stock_threshold' => 2,
        ]);

        MarketplaceProduct::query()->create([
            'product_id' => Product::factory()->create()->id,
            'marketplace' => 'trendyol',
            'status' => SyncStatus::Error,
            'error_message' => 'Test sync error',
        ]);

        ActivityLog::query()->create([
            'user_id' => $user->id,
            'user_name' => $user->name,
            'event' => 'product.updated',
            'description' => 'Ürün fiyatı güncellendi',
            'ip_address' => '127.0.0.1',
        ]);

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Aksiyon merkezi', false)
            ->assertSee('Telegram anlık bildirim kanalıdır', false)
            ->assertSee('Son 14 gün ciro', false)
            ->assertSee('Ödeme bekleyen sipariş', false)
            ->assertSee('Hazırlanacak sipariş', false)
            ->assertSee('Stok riski', false)
            ->assertSee('Pazaryeri senkron hatası', false)
            ->assertSee('Son işlemler', false)
            ->assertSee('Ürün fiyatı güncellendi', false)
            ->assertDontSee('Aktif panel kullanıcı', false);
    }

    public function test_dashboard_empty_inbox_when_no_actions(): void
    {
        $user = User::factory()->superAdmin()->create();

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Aksiyon merkezi', false)
            ->assertSee('Şu an müdahale gerektiren açık görev yok.', false);
    }
}
