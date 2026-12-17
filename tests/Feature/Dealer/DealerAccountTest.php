<?php

declare(strict_types=1);

namespace Tests\Feature\Dealer;

use App\Mail\DealerApprovedMail;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\Product;
use App\Models\User;
use App\Support\Storefront\CatalogFilter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class DealerAccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['kosar.dealer.enabled' => true]);
    }

    /**
     * @return array<string, string>
     */
    private function registration(array $overrides = []): array
    {
        return $overrides + [
            'first_name' => 'Ayşe',
            'last_name' => 'Yılmaz',
            'email' => 'bayi@example.com',
            'phone' => '05551234567',
            'company_name' => 'Patili Dünya Ltd. Şti.',
            'tax_office' => 'Kadıköy',
            'tax_number' => '1234567890',
            'password' => 'sifre12345',
            'password_confirmation' => 'sifre12345',
            'accept_terms' => '1',
        ];
    }

    public function test_dealer_registration_requires_company_and_tax_fields(): void
    {
        $this->get(route('account.register'))
            ->assertOk()
            ->assertSee('Bayi başvurusu', false)
            ->assertSee('name="tax_number"', false);

        $this->from(route('account.register'))
            ->post(route('account.register.store'), $this->registration([
                'company_name' => '',
                'tax_number' => '12345',
            ]))
            ->assertRedirect(route('account.register'))
            ->assertSessionHasErrors(['company_name', 'tax_number']);

        $this->assertDatabaseMissing('customers', ['email' => 'bayi@example.com']);
    }

    public function test_new_dealer_is_pending_and_sees_waiting_notice(): void
    {
        $this->post(route('account.register.store'), $this->registration())
            ->assertRedirect(route('account.show'));

        $customer = Customer::query()->where('email', 'bayi@example.com')->firstOrFail();

        $this->assertSame(Customer::APPROVAL_PENDING, $customer->approval_status);
        $this->assertSame('Patili Dünya Ltd. Şti.', $customer->company_name);
        $this->assertSame('1234567890', $customer->tax_number);
        $this->assertAuthenticatedAs($customer, 'customer');

        $this->get(route('account.show'))
            ->assertOk()
            ->assertSee('Hesabınız onay bekliyor', false);
    }

    public function test_guests_and_pending_dealers_do_not_see_prices_or_cart(): void
    {
        $product = Product::factory()->priced(1800)->create(['name' => 'Kedi Maması 10 kg']);

        $this->get($product->url())
            ->assertOk()
            ->assertSee('Kedi Maması 10 kg', false)
            ->assertDontSee('1.800', false)
            ->assertDontSee('"priceCurrency"', false)
            ->assertSee('bayi girişi yapın', false);

        $this->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1])
            ->assertRedirect(route('account.login'));
        $this->get('/sepet/')->assertRedirect(route('account.login'));
        $this->get(route('checkout.show'))->assertRedirect(route('account.login'));
        $this->assertDatabaseCount('cart_items', 0);

        $pending = Customer::factory()->pendingDealer()->create();

        $this->actingAs($pending, 'customer')
            ->get($product->url())
            ->assertOk()
            ->assertDontSee('1.800', false)
            ->assertSee('onaylandığında', false);

        $this->actingAs($pending, 'customer')
            ->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 1])
            ->assertRedirect(route('account.show'));
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_price_sorting_and_filters_are_ignored_for_guests(): void
    {
        $filter = CatalogFilter::fromRequest(
            Request::create('/', 'GET', ['sort' => 'price-desc', 'min_price' => '5', 'max_price' => '9'])
        );

        $this->assertSame('featured', $filter->sort);
        $this->assertNull($filter->minPrice);
        $this->assertNull($filter->maxPrice);
    }

    public function test_approved_dealer_sees_prices_and_can_order(): void
    {
        $product = Product::factory()->priced(1800)->create(['name' => 'Kedi Maması 10 kg']);
        $dealer = Customer::factory()->create(['approval_status' => Customer::APPROVAL_APPROVED]);

        $this->actingAs($dealer, 'customer')
            ->get($product->url())
            ->assertOk()
            ->assertSee('1.800', false);

        $this->actingAs($dealer, 'customer')
            ->post(route('cart.add'), ['product_id' => $product->id, 'quantity' => 2])
            ->assertRedirect();

        $this->actingAs($dealer, 'customer')
            ->get('/sepet/')
            ->assertOk()
            ->assertSee('Kedi Maması 10 kg', false);
    }

    public function test_admin_can_list_and_approve_pending_dealer_and_mail_is_sent(): void
    {
        Mail::fake();
        config([
            'kosar.safety.allow_live_writes' => true,
            'kosar.safety.channels.notifications' => true,
        ]);

        $admin = User::factory()->superAdmin()->create();
        $pending = Customer::factory()->pendingDealer()->create(['email' => 'bekleyen@example.com']);
        $approved = Customer::factory()->create(['email' => 'onayli@example.com']);

        $this->actingAs($admin)
            ->get(route('admin.customers.index', ['approval' => 'pending']))
            ->assertOk()
            ->assertSee('bekleyen@example.com', false)
            ->assertDontSee('onayli@example.com', false)
            ->assertSee('Onay bekleyen bayiler (1)', false);

        $this->actingAs($admin)
            ->get(route('admin.customers.show', $pending))
            ->assertOk()
            ->assertSee('Örnek Pet Ltd. Şti.', false)
            ->assertSee('Bayiyi onayla', false);

        $this->actingAs($admin)
            ->post(route('admin.customers.approve', $pending))
            ->assertRedirect();

        $pending->refresh();
        $this->assertTrue($pending->isApproved());
        $this->assertNotNull($pending->approved_at);
        $this->assertSame($admin->id, $pending->approved_by);
        $this->assertTrue($pending->groups->contains('slug', 'bayi'));

        Mail::assertSent(DealerApprovedMail::class, fn (DealerApprovedMail $mail) => $mail->hasTo('bekleyen@example.com'));
        $this->assertDatabaseHas('integration_logs', ['action' => 'dealer.approved', 'was_dry_run' => 0]);
    }

    public function test_approval_mail_is_dry_run_when_notifications_are_off(): void
    {
        Mail::fake();
        $admin = User::factory()->superAdmin()->create();
        $pending = Customer::factory()->pendingDealer()->create();

        $this->actingAs($admin)->post(route('admin.customers.approve', $pending))->assertRedirect();

        Mail::assertNothingSent();
        $this->assertDatabaseHas('integration_logs', ['action' => 'dealer.approved', 'was_dry_run' => 1]);
    }

    public function test_admin_can_reject_and_dealer_loses_access(): void
    {
        $admin = User::factory()->superAdmin()->create();
        $dealer = Customer::factory()->create();
        $group = CustomerGroup::query()->create(['name' => 'Bayi', 'slug' => 'bayi', 'is_active' => true]);
        $dealer->groups()->attach($group);

        $this->actingAs($admin)->post(route('admin.customers.reject', $dealer))->assertRedirect();

        $dealer->refresh();
        $this->assertTrue($dealer->isRejected());
        $this->assertFalse($dealer->groups->contains('id', $group->id));

        $this->actingAs($dealer, 'customer')
            ->get(route('account.show'))
            ->assertOk()
            ->assertSee('onaylanmadı', false);
    }

    public function test_approval_requires_customer_manage_permission(): void
    {
        $viewer = User::factory()->create();
        $pending = Customer::factory()->pendingDealer()->create();

        $this->actingAs($viewer)
            ->post(route('admin.customers.approve', $pending))
            ->assertForbidden();

        $this->assertTrue($pending->fresh()->isPendingApproval());
    }

    public function test_retail_mode_keeps_old_behaviour(): void
    {
        config(['kosar.dealer.enabled' => false]);
        $product = Product::factory()->priced(1800)->create();

        $this->get($product->url())->assertOk()->assertSee('1.800', false);

        $this->post(route('account.register.store'), $this->registration([
            'company_name' => '',
            'tax_office' => '',
            'tax_number' => '',
        ]))->assertRedirect('/hesabim/');

        $this->assertTrue(Customer::query()->where('email', 'bayi@example.com')->firstOrFail()->isApproved());
    }
}
