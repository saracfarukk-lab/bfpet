<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\User;
use App\Support\Auth\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerGroupTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_groups_and_assignment(): void
    {
        $user = User::factory()->superAdmin()->create();
        $customer = Customer::factory()->create();

        $this->actingAs($user)
            ->get(route('admin.customer-groups.index'))
            ->assertOk()
            ->assertSee('VIP', false)
            ->assertSee('Bayi', false);

        $vip = CustomerGroup::query()->where('slug', 'vip')->firstOrFail();

        $this->actingAs($user)
            ->put(route('admin.customers.groups', $customer), [
                'groups' => [$vip->id],
            ])
            ->assertRedirect();

        $this->assertTrue($customer->fresh()->groups->contains('id', $vip->id));

        $this->actingAs($user)
            ->get(route('admin.customers.index', ['group' => $vip->id]))
            ->assertOk()
            ->assertSee($customer->email, false);

        $this->actingAs($user)
            ->get(route('admin.customers.show', $customer))
            ->assertOk()
            ->assertSee('VIP', false);
    }

    public function test_group_crud_requires_manage(): void
    {
        $viewer = User::factory()->withPermissions([
            Permissions::DASHBOARD_VIEW,
            Permissions::CUSTOMERS_VIEW,
        ])->create();

        $this->actingAs($viewer)
            ->get(route('admin.customer-groups.index'))
            ->assertOk();

        $this->actingAs($viewer)
            ->post(route('admin.customer-groups.store'), [
                'name' => 'Kurumsal',
                'badge_color' => 'blue',
            ])
            ->assertForbidden();
    }
}
