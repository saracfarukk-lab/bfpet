<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\Auth\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->superAdmin()->create();
    }

    public function test_admin_can_create_a_role_with_permissions(): void
    {
        $permissionIds = Permission::query()
            ->whereIn('name', [Permissions::ORDERS_VIEW, Permissions::ORDERS_MANAGE])
            ->pluck('id')
            ->all();

        $this->actingAs($this->admin())
            ->post(route('admin.roles.store'), [
                'name' => 'siparis-takip',
                'label' => 'Sipariş Takip',
                'description' => 'Yalnızca sipariş modülü.',
                'permissions' => $permissionIds,
            ])
            ->assertRedirect(route('admin.roles.index'));

        $role = Role::query()->where('name', 'siparis-takip')->firstOrFail();

        $this->assertFalse($role->is_system);
        $this->assertEqualsCanonicalizing($permissionIds, $role->permissions->pluck('id')->all());
    }

    public function test_machine_name_must_be_a_slug(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.roles.store'), [
                'name' => 'Geçersiz Ad',
                'label' => 'Geçersiz',
            ])
            ->assertSessionHasErrors('name');
    }

    public function test_system_roles_cannot_be_deleted(): void
    {
        $role = Role::query()->where('name', 'satis')->firstOrFail();

        $this->actingAs($this->admin())
            ->delete(route('admin.roles.destroy', $role))
            ->assertSessionHasErrors('role');

        $this->assertDatabaseHas('roles', ['id' => $role->id]);
    }

    public function test_system_role_machine_name_cannot_be_changed(): void
    {
        $role = Role::query()->where('name', 'depo')->firstOrFail();

        $this->actingAs($this->admin())
            ->put(route('admin.roles.update', $role), [
                'name' => 'yeni-makine-adi',
                'label' => 'Depo Güncel',
            ]);

        $role->refresh();

        $this->assertSame('depo', $role->name);
        $this->assertSame('Depo Güncel', $role->label);
    }

    public function test_super_admin_permissions_are_not_editable(): void
    {
        $role = Role::query()->where('name', Role::SUPER_ADMIN)->firstOrFail();

        $this->actingAs($this->admin())
            ->put(route('admin.roles.update', $role), [
                'name' => Role::SUPER_ADMIN,
                'label' => 'Süper Yönetici',
                'permissions' => Permission::query()->limit(1)->pluck('id')->all(),
            ]);

        $this->assertSame(0, $role->permissions()->count());
    }

    public function test_role_with_assigned_users_cannot_be_deleted(): void
    {
        $role = Role::query()->create([
            'name' => 'gecici-rol',
            'label' => 'Geçici Rol',
            'is_system' => false,
        ]);

        User::factory()->create()->roles()->sync([$role->id]);

        $this->actingAs($this->admin())
            ->delete(route('admin.roles.destroy', $role))
            ->assertSessionHasErrors('role');

        $this->assertDatabaseHas('roles', ['id' => $role->id]);
    }

    public function test_permission_changes_take_effect_immediately(): void
    {
        $user = User::factory()->withPermissions([Permissions::DASHBOARD_VIEW])->create();

        $this->actingAs($user)->get(route('admin.activity-logs.index'))->assertForbidden();

        $user->roles->first()->permissions()->attach(
            Permission::query()->where('name', Permissions::LOGS_VIEW)->value('id')
        );

        $this->actingAs($user->fresh())->get(route('admin.activity-logs.index'))->assertOk();
    }
}
