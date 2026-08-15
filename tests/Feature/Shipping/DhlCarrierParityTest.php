<?php

declare(strict_types=1);

namespace Tests\Feature\Shipping;

use App\Models\Order;
use App\Models\User;
use App\Services\Shipping\CarrierManager;
use App\Services\Shipping\OrderShipmentService;
use App\Support\Settings\SettingsRepository;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DhlCarrierParityTest extends TestCase
{
    use RefreshDatabase;

    public function test_dhl_plan_dispatch_sync_are_dry_run_by_default(): void
    {
        Storage::fake('local');

        $user = User::factory()->superAdmin()->create();
        app(SettingsRepository::class)->set('shipping', 'dhl_enabled', true, 'bool');
        app(SettingsRepository::class)->set('shipping', 'dhl_sandbox', true, 'bool');

        $order = Order::factory()->create([
            'billing_address' => [
                'email' => 'musteri@example.com',
                'first_name' => 'Ali',
                'last_name' => 'Yılmaz',
            ],
        ]);

        $this->actingAs($user)
            ->post(route('admin.orders.shipments.plan', $order), ['carrier' => 'dhl'])
            ->assertRedirect();

        $shipment = $order->fresh()->shipments()->first();
        $this->assertNotNull($shipment);
        $this->assertSame('planned', $shipment->status);

        $this->actingAs($user)
            ->post(route('admin.orders.shipments.dispatch', [$order, $shipment]))
            ->assertRedirect();

        $shipment->refresh();
        $this->assertSame('shipped', $shipment->status);
        $this->assertNotEmpty($shipment->tracking_number);
        $this->assertTrue((bool) data_get($shipment->meta, 'dry_run'));
        Storage::disk('local')->assertExists($shipment->label_path);

        $this->actingAs($user)
            ->post(route('admin.orders.shipments.sync', [$order, $shipment]))
            ->assertRedirect();

        $this->assertNotNull($shipment->fresh()->last_synced_at);
    }

    public function test_carrier_manager_resolves_manual_and_dhl(): void
    {
        $manager = app(CarrierManager::class);
        $this->assertSame('manual', $manager->provider('manual')->key());
        $this->assertSame('dhl', $manager->provider('dhl')->key());

        app(SettingsRepository::class)->set('shipping', 'dhl_enabled', true, 'bool');
        $this->assertTrue($manager->provider('dhl')->testConnection()['ok']);
    }

    public function test_shipping_settings_page_ok(): void
    {
        $user = User::factory()->superAdmin()->create();
        $this->actingAs($user)->get(route('admin.integrations.shipping.edit'))->assertOk();
    }

    public function test_order_shipment_service_manual_dispatch(): void
    {
        Storage::fake('local');
        $order = Order::factory()->create();
        $service = app(OrderShipmentService::class);
        $shipment = $service->plan($order, 'manual');
        $dispatched = $service->dispatch($shipment);
        $this->assertSame('shipped', $dispatched->status);
        $this->assertStringStartsWith('MAN', (string) $dispatched->tracking_number);
    }
}
