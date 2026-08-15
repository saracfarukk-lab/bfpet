<?php

declare(strict_types=1);

namespace Tests\Feature\Storefront;

use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class CustomerAccountTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_customer_can_register_and_see_the_account_dashboard(): void
    {
        $this->post(route('account.register.store'), [
            'first_name' => 'Ayşe',
            'last_name' => 'Yılmaz',
            'email' => 'ayse@example.com',
            'phone' => '05551234567',
            'password' => 'sifre12345',
            'password_confirmation' => 'sifre12345',
            'accept_terms' => '1',
        ])->assertRedirect('/hesabim/');

        $this->assertAuthenticatedAs(Customer::query()->where('email', 'ayse@example.com')->first(), 'customer');

        $this->get('/hesabim/')
            ->assertOk()
            ->assertSee('Ayşe Yılmaz', false)
            ->assertSee('noindex, nofollow', false);
    }

    public function test_a_customer_can_log_in_and_merge_a_guest_cart(): void
    {
        $customer = Customer::factory()->create([
            'email' => 'musteri@example.com',
            'password' => 'password',
        ]);
        $product = Product::factory()->priced(1800)->create(['name' => 'Aero Mini']);

        $this->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1]);

        $this->post(route('account.login.store'), [
            'email' => 'musteri@example.com',
            'password' => 'password',
        ])->assertRedirect('/hesabim/');

        $this->assertAuthenticatedAs($customer->fresh(), 'customer');
        $this->get('/sepet/')->assertSee('Aero Mini', false);
        $this->assertDatabaseHas('carts', ['customer_id' => $customer->id]);
    }

    public function test_inactive_customers_cannot_log_in(): void
    {
        Customer::factory()->inactive()->create([
            'email' => 'pasif@example.com',
            'password' => 'password',
        ]);

        $this->from(route('account.login'))
            ->post(route('account.login.store'), [
                'email' => 'pasif@example.com',
                'password' => 'password',
            ])
            ->assertRedirect(route('account.login'))
            ->assertSessionHasErrors('email');
    }

    public function test_a_customer_only_sees_their_own_orders(): void
    {
        $owner = Customer::factory()->create();
        $other = Customer::factory()->create();
        $mine = Order::factory()->create(['customer_id' => $owner->id, 'number' => '100111']);
        Order::factory()->create(['customer_id' => $other->id, 'number' => '100222']);

        $this->actingAs($owner, 'customer')
            ->get('/hesabim/siparisler')
            ->assertOk()
            ->assertSee('100111', false)
            ->assertDontSee('100222', false);

        $this->actingAs($owner, 'customer')
            ->get(route('account.orders.show', $mine->number))
            ->assertOk();

        $this->actingAs($owner, 'customer')
            ->get(route('account.orders.show', '100222'))
            ->assertNotFound();
    }

    public function test_the_account_order_page_shows_addresses_and_totals(): void
    {
        $customer = Customer::factory()->create();
        $order = Order::factory()->create([
            'customer_id' => $customer->id,
            'number' => '100333',
            'billing_address' => [
                'first_name' => 'Ayşe',
                'last_name' => 'Yılmaz',
                'address_line_1' => 'Moda Cad. 10',
                'city' => 'İstanbul',
                'phone' => '05551234567',
                'email' => 'ayse@example.com',
            ],
            'shipping_address' => [
                'first_name' => 'Mehmet',
                'last_name' => 'Demir',
                'address_line_1' => 'Tunalı Hilmi 12',
                'city' => 'Ankara',
            ],
        ]);

        $this->actingAs($customer, 'customer')
            ->get(route('account.orders.show', $order->number))
            ->assertOk()
            ->assertSee('Fatura adresi', false)
            ->assertSee('Teslimat adresi', false)
            ->assertSee('İstanbul', false)
            ->assertSee('Ankara', false)
            ->assertSee('Moda Cad. 10', false);
    }

    public function test_login_from_checkout_returns_to_checkout(): void
    {
        $customer = Customer::factory()->create([
            'email' => 'odeme@example.com',
            'password' => 'password',
        ]);
        $product = Product::factory()->priced(1800)->create(['stock_quantity' => 2]);

        $this->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1]);

        $this->get(route('account.login', ['redirect' => '/odeme/']))->assertOk();

        $this->post(route('account.login.store'), [
            'email' => 'odeme@example.com',
            'password' => 'password',
        ])->assertRedirect('/odeme/');

        $this->assertAuthenticatedAs($customer->fresh(), 'customer');
    }

    public function test_a_customer_can_save_an_address(): void
    {
        $customer = Customer::factory()->create();

        $this->actingAs($customer, 'customer')
            ->post(route('account.addresses.store'), [
                'type' => 'shipping',
                'first_name' => 'Ayşe',
                'last_name' => 'Yılmaz',
                'address_line_1' => 'Bağdat Cad. 1',
                'city' => 'İstanbul',
                'is_default' => '1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('customer_addresses', [
            'customer_id' => $customer->id,
            'city' => 'İstanbul',
            'is_default' => 1,
        ]);
    }

    public function test_a_customer_can_update_an_address(): void
    {
        $customer = Customer::factory()->create();
        $address = CustomerAddress::factory()->create([
            'customer_id' => $customer->id,
            'city' => 'İstanbul',
            'first_name' => 'Ayşe',
            'last_name' => 'Yılmaz',
            'address_line_1' => 'Moda Cad. 10',
        ]);

        $this->actingAs($customer, 'customer')
            ->put(route('account.addresses.update', $address), [
                'type' => 'shipping',
                'first_name' => 'Ayşe',
                'last_name' => 'Yılmaz',
                'address_line_1' => 'Bağdat Cad. 20',
                'city' => 'Ankara',
                'is_default' => '1',
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('customer_addresses', [
            'id' => $address->id,
            'city' => 'Ankara',
            'address_line_1' => 'Bağdat Cad. 20',
        ]);
    }

    public function test_password_reset_is_recorded_without_sending_mail(): void
    {
        Mail::fake();
        $customer = Customer::factory()->create(['email' => 'ayse@example.com']);

        $this->get(route('account.password.request'))
            ->assertOk()
            ->assertSee('Parola sıfırlama', false)
            ->assertSee('noindex, nofollow', false);

        $this->from(route('account.password.request'))
            ->post(route('account.password.email'), ['email' => 'ayse@example.com'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseHas('customer_password_reset_tokens', [
            'email' => 'ayse@example.com',
        ]);
        $this->assertDatabaseHas('integration_logs', [
            'action' => 'password.reset',
            'was_dry_run' => 1,
        ]);
        Mail::assertNothingSent();

        $token = Password::broker('customers')->createToken($customer);

        $this->post(route('account.password.update'), [
            'token' => $token,
            'email' => 'ayse@example.com',
            'password' => 'yenisifre123',
            'password_confirmation' => 'yenisifre123',
        ])->assertRedirect(route('account.login'));

        $this->post(route('account.login.store'), [
            'email' => 'ayse@example.com',
            'password' => 'yenisifre123',
        ])->assertRedirect();

        $this->assertAuthenticatedAs($customer->fresh(), 'customer');
    }

    public function test_password_reset_for_unknown_email_does_not_leak_existence(): void
    {
        Mail::fake();

        $this->from(route('account.password.request'))
            ->post(route('account.password.email'), ['email' => 'yok@example.com'])
            ->assertRedirect()
            ->assertSessionHas('status');

        $this->assertDatabaseMissing('customer_password_reset_tokens', [
            'email' => 'yok@example.com',
        ]);
        Mail::assertNothingSent();
    }
}
