<?php

declare(strict_types=1);

namespace Tests\Feature\Field;

use App\Enums\OrderStatus;
use App\Enums\ProductType;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Models\Role;
use App\Models\User;
use App\Support\Dealer\DealerAccess;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class FieldOrderTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['kosar.dealer.enabled' => true]);
        DealerAccess::dealerGroup()->update(['discount_rate' => 10]);
    }

    private function rep(string $role = 'saha'): User
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach(Role::query()->where('name', $role)->firstOrFail());

        return $user;
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function cari(array $overrides = []): array
    {
        return $overrides + [
            'company_name' => 'Şirin Pet Shop',
            'first_name' => 'Ayşe',
            'last_name' => 'Yılmaz',
            'phone' => '0532 111 22 33',
            'tax_office' => 'Kadıköy',
            'tax_number' => '1234567890',
            'city' => 'İstanbul',
            'district' => 'Kadıköy',
            'address_line_1' => 'Moda Cad. No: 1',
        ];
    }

    private function customer(User $rep, float $limit = 0): Customer
    {
        $this->actingAs($rep)->post(route('field.customers.store'), $this->cari());
        $customer = Customer::query()->latest('id')->firstOrFail();
        $customer->update(['credit_limit' => $limit]);

        return $customer;
    }

    private function product(float $price = 100, array $attributes = []): Product
    {
        return Product::factory()->create($attributes + [
            'type' => ProductType::Simple,
            'status' => 'published',
            'regular_price' => $price,
            'sale_price' => null,
            'manage_stock' => true,
            'stock_quantity' => 50,
            'stock_status' => 'instock',
        ]);
    }

    /**
     * @param  array<string, int>  $items
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $items, array $overrides = []): array
    {
        return $overrides + [
            'items' => $items,
            'payment_method' => 'field_collection',
            'client_token' => (string) Str::uuid(),
        ];
    }

    public function test_field_screen_requires_login_and_permission(): void
    {
        $this->get('/saha')->assertRedirect(route('admin.login'));
        $this->actingAs($this->rep('icerik'))->get('/saha')->assertForbidden();
        $this->actingAs($this->rep('satis'))->get('/saha')->assertOk();
    }

    public function test_field_rep_lands_on_field_screen_and_cannot_open_panel(): void
    {
        $rep = $this->rep();
        $rep->forceFill(['password' => 'parola-12345'])->save();

        $this->post(route('admin.login.store'), ['email' => $rep->email, 'password' => 'parola-12345'])
            ->assertRedirect(route('field.index'));

        $this->get(route('admin.dashboard'))->assertForbidden();
        $this->get(route('admin.login'))->assertRedirect(route('field.index'));
    }

    public function test_saving_customer_opens_customer_specific_order_panel(): void
    {
        $rep = $this->rep();
        $product = $this->product(200);

        $response = $this->actingAs($rep)->post(route('field.customers.store'), $this->cari());
        $customer = Customer::query()->latest('id')->firstOrFail();

        $response->assertRedirect(route('field.orders.create', $customer));
        $this->assertTrue($customer->isApproved());
        $this->assertSame($rep->id, (int) $customer->created_by_user_id);
        $this->assertNull($customer->contactEmail());
        $this->assertSame(2, $customer->addresses()->count());
        $this->assertTrue($customer->groups()->where('slug', 'bayi')->exists());

        $this->get(route('field.orders.create', $customer))
            ->assertOk()
            ->assertSee('Şirin Pet Shop')
            ->assertSee($product->id.'-0', false)
            ->assertSee('"price":180', false);
    }

    public function test_required_customer_fields_are_validated(): void
    {
        $this->actingAs($this->rep())
            ->post(route('field.customers.store'), $this->cari(['company_name' => '', 'phone' => '123', 'tax_number' => '99', 'city' => '']))
            ->assertSessionHasErrors(['company_name', 'phone', 'tax_number', 'city']);

        $this->assertSame(0, Customer::query()->count());
    }

    public function test_known_tax_number_opens_existing_customer(): void
    {
        $rep = $this->rep();
        $existing = $this->customer($rep);

        $this->post(route('field.customers.store'), $this->cari(['company_name' => 'Başka Ad']))
            ->assertRedirect(route('field.orders.create', $existing));

        $this->assertSame(1, Customer::query()->count());
        $this->assertSame('Şirin Pet Shop', $existing->fresh()->company_name);

        $existing->update(['is_active' => false]);
        $this->post(route('field.customers.store'), $this->cari())->assertSessionHasErrors('tax_number');
    }

    public function test_search_matches_turkish_letters_case_insensitively(): void
    {
        $this->customer($this->rep());

        $this->get(route('field.index', ['q' => 'şirin']))->assertSee('Şirin Pet Shop');
        $this->get(route('field.index', ['q' => 'ŞİRİN']))->assertSee('Şirin Pet Shop');
        $this->get(route('field.index', ['q' => 'yok%']))->assertDontSee('Şirin Pet Shop');
    }

    public function test_order_uses_dealer_price_and_reduces_stock(): void
    {
        $rep = $this->rep();
        $customer = $this->customer($rep);
        $product = $this->product(120);

        $this->post(route('field.orders.store', $customer), $this->payload([$product->id.'-0' => 3], ['note' => 'Sabah teslim']));

        $order = Order::query()->with('items')->firstOrFail();
        $this->assertSame('field', $order->created_via);
        $this->assertSame($rep->id, (int) $order->created_by_user_id);
        $this->assertSame(OrderStatus::OnHold, $order->status);
        $this->assertSame('324.00', $order->grand_total);
        $this->assertSame('54.00', $order->tax_total);
        $this->assertSame('108.00', $order->items[0]->unit_price);
        $this->assertSame('Kadıköy', $order->shipping_address['district']);
        $this->assertNull($order->billing_address['email']);
        $this->assertNull($order->paid_at);
        $this->assertSame(47, (int) $product->fresh()->stock_quantity);

        $this->get(route('field.orders.show', $order))->assertOk()->assertSee('324,00')->assertSee('wa.me/905321112233', false);
    }

    public function test_variation_without_stock_tracking_stays_in_stock(): void
    {
        $customer = $this->customer($this->rep());
        $product = $this->product(100, ['type' => ProductType::Variable, 'manage_stock' => false]);
        $variation = ProductVariation::query()->create([
            'product_id' => $product->id,
            'sku' => 'RENK-1',
            'attribute_values' => ['Renk' => 'Mavi'],
            'regular_price' => 100,
            'manage_stock' => false,
        ]);

        $this->post(route('field.orders.store', $customer), $this->payload(["{$product->id}-{$variation->id}" => 5]));

        $this->assertDatabaseHas('order_items', ['product_variation_id' => $variation->id, 'sku' => 'RENK-1', 'quantity' => 5]);
        $this->assertSame('instock', $variation->fresh()->stock_status->value);

        $this->post(route('field.orders.store', $customer), $this->payload(["{$product->id}-0" => 1]))
            ->assertSessionHasErrors('order');
    }

    public function test_same_submission_is_saved_once(): void
    {
        $customer = $this->customer($this->rep());
        $payload = $this->payload([$this->product()->id.'-0' => 2]);

        $this->post(route('field.orders.store', $customer), $payload);
        $this->post(route('field.orders.store', $customer), $payload)
            ->assertRedirect(route('field.orders.show', Order::query()->firstOrFail()));

        $this->assertSame(1, Order::query()->count());
    }

    public function test_credit_limit_is_enforced(): void
    {
        $customer = $this->customer($this->rep(), limit: 200);
        $key = $this->product(100)->id.'-0';

        $this->post(route('field.orders.store', $customer), $this->payload([$key => 3], ['payment_method' => 'on_account']))
            ->assertSessionHasErrors('order');
        $this->assertSame(0, Order::query()->count());

        $this->post(route('field.orders.store', $customer), $this->payload([$key => 2], ['payment_method' => 'on_account']));
        $this->assertSame(OrderStatus::Processing, Order::query()->firstOrFail()->status);
    }

    public function test_stock_shortage_and_pending_customer_block_order(): void
    {
        $customer = $this->customer($this->rep());
        $key = $this->product(100, ['stock_quantity' => 2])->id.'-0';

        $this->post(route('field.orders.store', $customer), $this->payload([$key => 3]))->assertSessionHasErrors('order');

        $customer->forceFill(['approval_status' => Customer::APPROVAL_PENDING])->save();
        $this->post(route('field.orders.store', $customer), $this->payload([$key => 1]))->assertSessionHasErrors('order');
        $this->get(route('field.orders.create', $customer))->assertSee('yönetici onayı bekliyor');

        $this->assertSame(0, Order::query()->count());
    }

    public function test_customer_waits_for_approval_when_auto_approve_is_off(): void
    {
        config(['kosar.field.auto_approve' => false]);

        $this->assertTrue($this->customer($this->rep())->isPendingApproval());
    }

    public function test_rep_cannot_open_another_reps_order(): void
    {
        $customer = $this->customer($this->rep());
        $this->post(route('field.orders.store', $customer), $this->payload([$this->product()->id.'-0' => 1]));
        $order = Order::query()->firstOrFail();

        $this->actingAs($this->rep())->get(route('field.orders.show', $order))->assertNotFound();
        $this->actingAs($this->rep('satis'))->get(route('field.orders.show', $order))->assertOk();
    }

    public function test_office_marks_field_collection_as_paid(): void
    {
        $customer = $this->customer($this->rep());
        $this->post(route('field.orders.store', $customer), $this->payload([$this->product()->id.'-0' => 1]));
        $order = Order::query()->firstOrFail();

        $this->actingAs($this->rep('satis'));
        $this->get(route('admin.orders.show', $order))->assertOk()->assertSee('Tahsilat alındı')->assertSee('Saha');
        $this->post(route('admin.orders.on-account-paid', $order));

        $this->assertNotNull($order->fresh()->paid_at);
    }
}
