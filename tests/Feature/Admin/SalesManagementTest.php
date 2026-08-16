<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Enums\InquiryStatus;
use App\Enums\OrderStatus;
use App\Enums\QuoteStatus;
use App\Models\BulkQuote;
use App\Models\ContactInquiry;
use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StockReservation;
use App\Models\User;
use App\Support\Auth\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SalesManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_filters_and_bulk_status_update(): void
    {
        $user = User::factory()->superAdmin()->create();
        $pending = Order::factory()->create([
            'status' => OrderStatus::Pending,
            'created_via' => 'checkout',
            'paid_at' => null,
            'placed_at' => now()->subDays(2),
        ]);
        $paid = Order::factory()->create([
            'status' => OrderStatus::Pending,
            'created_via' => 'admin',
            'paid_at' => now(),
            'payment_method' => 'paytr',
            'placed_at' => now(),
        ]);
        Order::factory()->create([
            'status' => OrderStatus::Completed,
            'created_via' => 'marketplace',
            'placed_at' => now()->subDays(10),
        ]);

        $this->actingAs($user)
            ->get(route('admin.orders.index', [
                'payment' => 'unpaid',
                'via' => 'checkout',
                'date_from' => now()->subDays(3)->toDateString(),
            ]))
            ->assertOk()
            ->assertSee($pending->number, false)
            ->assertDontSee($paid->number, false);

        $this->actingAs($user)
            ->get(route('admin.orders.index', ['payment' => 'paid', 'via' => 'admin']))
            ->assertOk()
            ->assertSee($paid->number, false)
            ->assertSee('Kanal', false)
            ->assertSee('Ödenmedi', false);

        $this->actingAs($user)
            ->post(route('admin.orders.bulk'), [
                'orders' => [$pending->id, $paid->id],
                'bulk_action' => 'status',
                'status' => OrderStatus::Processing->value,
            ])
            ->assertRedirect(route('admin.orders.index'));

        $this->assertSame(OrderStatus::Processing, $pending->fresh()->status);
        $this->assertSame(OrderStatus::Processing, $paid->fresh()->status);
    }

    public function test_processing_an_order_consumes_reserved_stock(): void
    {
        $user = User::factory()->superAdmin()->create();
        $product = Product::factory()->create(['stock_quantity' => 10, 'name' => 'KSV-600']);
        $order = Order::factory()->create(['status' => OrderStatus::Pending]);
        OrderItem::factory()->forProduct($product, 3)->create(['order_id' => $order->id]);
        StockReservation::query()->create([
            'product_id' => $product->id,
            'order_id' => $order->id,
            'quantity' => 3,
            'expires_at' => now()->addHour(),
        ]);

        $this->actingAs($user)
            ->put(route('admin.orders.status', $order), [
                'status' => OrderStatus::Processing->value,
            ])
            ->assertRedirect();

        $this->assertSame(OrderStatus::Processing, $order->fresh()->status);
        $this->assertSame(7, (int) $product->fresh()->stock_quantity);
        $this->assertNotNull(StockReservation::query()->where('order_id', $order->id)->first()?->released_at);
    }

    public function test_cancelling_a_pending_order_releases_the_reservation_without_changing_stock(): void
    {
        $user = User::factory()->superAdmin()->create();
        $product = Product::factory()->create(['stock_quantity' => 10]);
        $order = Order::factory()->create(['status' => OrderStatus::Pending]);
        OrderItem::factory()->forProduct($product, 2)->create(['order_id' => $order->id]);
        StockReservation::query()->create([
            'product_id' => $product->id,
            'order_id' => $order->id,
            'quantity' => 2,
            'expires_at' => now()->addHour(),
        ]);

        $this->actingAs($user)
            ->put(route('admin.orders.status', $order), [
                'status' => OrderStatus::Cancelled->value,
            ])
            ->assertRedirect();

        $this->assertSame(10, (int) $product->fresh()->stock_quantity);
        $this->assertNotNull(StockReservation::query()->where('order_id', $order->id)->value('released_at'));
    }

    public function test_inventory_adjustment_writes_a_stock_movement(): void
    {
        $user = User::factory()->superAdmin()->create();
        $product = Product::factory()->create(['stock_quantity' => 4, 'sku' => 'KG-STK']);

        $this->actingAs($user)
            ->post(route('admin.inventory.adjust', $product), [
                'quantity_change' => 6,
                'note' => 'Sayım',
            ])
            ->assertRedirect();

        $this->assertSame(10, (int) $product->fresh()->stock_quantity);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $product->id,
            'quantity_change' => 6,
            'quantity_after' => 10,
            'note' => 'Sayım',
        ]);
    }

    public function test_admin_can_manage_coupons_and_customers(): void
    {
        $user = User::factory()->superAdmin()->create();
        $customer = Customer::factory()->create(['email' => 'musteri@example.com']);

        $this->actingAs($user)
            ->get(route('admin.customers.index'))
            ->assertOk()
            ->assertSee('musteri@example.com', false);

        $this->actingAs($user)
            ->post(route('admin.customers.toggle', $customer))
            ->assertRedirect();

        $this->assertFalse($customer->fresh()->is_active);

        $this->actingAs($user)
            ->post(route('admin.coupons.store'), [
                'code' => 'YAZ10',
                'type' => 'percent',
                'amount' => 10,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.coupons.index'));

        $this->assertDatabaseHas('coupons', ['code' => 'YAZ10']);
    }

    public function test_admin_can_record_shipment_print_invoice_and_list_payments(): void
    {
        $user = User::factory()->superAdmin()->create();
        $order = Order::factory()->corporate()->create(['status' => OrderStatus::Processing]);

        $this->actingAs($user)
            ->get(route('admin.payments.index'))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('admin.shipments.index'))
            ->assertOk();

        $this->actingAs($user)
            ->get(route('admin.invoices.index'))
            ->assertOk()
            ->assertSee($order->number, false);

        $this->actingAs($user)
            ->get(route('admin.orders.invoice', $order))
            ->assertOk()
            ->assertSee($order->company_title, false);

        $this->actingAs($user)
            ->post(route('admin.orders.shipments.store', $order), [
                'carrier' => 'yurtici',
                'tracking_number' => 'YK123456',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('shipments', [
            'order_id' => $order->id,
            'tracking_number' => 'YK123456',
            'carrier' => 'yurtici',
        ]);
    }

    public function test_a_sales_user_can_open_orders_but_a_content_editor_cannot(): void
    {
        $sales = User::factory()->withPermissions([
            Permissions::DASHBOARD_VIEW,
            Permissions::ORDERS_VIEW,
            Permissions::CUSTOMERS_VIEW,
        ])->create();

        $editor = User::factory()->withPermissions([
            Permissions::DASHBOARD_VIEW,
            Permissions::CONTENT_PAGES,
        ])->create();

        $this->actingAs($sales)->get(route('admin.orders.index'))->assertOk();
        $this->actingAs($sales)->get(route('admin.customers.index'))->assertOk();
        $this->actingAs($editor)->get(route('admin.orders.index'))->assertForbidden();
        $this->actingAs($editor)->get(route('admin.inventory.index'))->assertForbidden();
    }

    public function test_expired_reservations_are_released_by_the_command(): void
    {
        $product = Product::factory()->create();
        StockReservation::query()->create([
            'product_id' => $product->id,
            'quantity' => 1,
            'expires_at' => now()->subMinute(),
        ]);

        $this->artisan('kosar:release-expired-reservations')->assertSuccessful();

        $this->assertNotNull(StockReservation::query()->first()?->released_at);
    }

    public function test_quotes_and_contact_inquiries_are_managed_in_the_panel(): void
    {
        $user = User::factory()->superAdmin()->create();
        $product = Product::factory()->create(['name' => 'KSV-500']);
        $quote = BulkQuote::query()->create([
            'reference' => 'TKL-20260814-0001',
            'product_id' => $product->id,
            'quantity' => 8,
            'name' => 'Ayşe Yılmaz',
            'phone' => '05551234567',
            'email' => 'ayse@example.com',
            'kvkk_accepted' => true,
            'status' => QuoteStatus::New,
        ]);
        $inquiry = ContactInquiry::query()->create([
            'name' => 'Mehmet Demir',
            'phone' => '05559876543',
            'email' => 'mehmet@example.com',
            'subject' => 'Servis ve yedek parça',
            'message' => 'Pervane değişimi.',
            'kvkk_accepted' => true,
            'status' => InquiryStatus::New,
        ]);

        $this->actingAs($user)
            ->get(route('admin.quotes.index'))
            ->assertOk()
            ->assertSee('TKL-20260814-0001', false)
            ->assertSee('KSV-500', false);

        $this->actingAs($user)
            ->put(route('admin.quotes.update', $quote), [
                'status' => QuoteStatus::Quoted->value,
                'internal_note' => 'Fiyat gönderildi.',
            ])
            ->assertRedirect();

        $this->assertSame(QuoteStatus::Quoted, $quote->fresh()->status);

        $this->actingAs($user)
            ->get(route('admin.quotes.inquiries'))
            ->assertOk()
            ->assertSee('Mehmet Demir', false)
            ->assertSee('Servis ve yedek parça', false);

        $this->actingAs($user)
            ->put(route('admin.quotes.inquiries.update', $inquiry), [
                'status' => InquiryStatus::Contacted->value,
            ])
            ->assertRedirect();

        $this->assertSame(InquiryStatus::Contacted, $inquiry->fresh()->status);

        $editor = User::factory()->withPermissions([
            Permissions::DASHBOARD_VIEW,
            Permissions::CONTENT_PAGES,
        ])->create();

        $this->actingAs($editor)->get(route('admin.quotes.index'))->assertForbidden();
    }
}
