<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Permission;
use App\Models\User;
use App\Support\Auth\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_reaches_every_module(): void
    {
        $user = User::factory()->superAdmin()->create();

        foreach ([
            route('admin.dashboard'),
            route('admin.users.index'),
            route('admin.roles.index'),
            route('admin.activity-logs.index'),
            route('admin.campaigns.index'),
        ] as $url) {
            $this->actingAs($user)->get($url)->assertOk();
        }

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Kampanyalar', false)
            ->assertSee('11/13 adım tamam', false)
            ->assertSee('devam ediyor', false)
            ->assertSee('bekliyor', false)
            ->assertDontSee('hazırlanıyor', false);
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $user = User::factory()
            ->withPermissions([Permissions::DASHBOARD_VIEW])
            ->create();

        $this->actingAs($user)->get(route('admin.dashboard'))->assertOk();
        $this->actingAs($user)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.roles.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.activity-logs.index'))->assertForbidden();
        $this->actingAs($user)->get(route('admin.campaigns.index'))->assertForbidden();
    }

    public function test_navigation_hides_modules_the_user_cannot_access(): void
    {
        $user = User::factory()
            ->withPermissions([Permissions::DASHBOARD_VIEW])
            ->create();

        $this->actingAs($user)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertDontSee('Roller ve Yetkiler')
            ->assertDontSee('İşlem Logları', false);
    }

    public function test_inactive_user_holds_no_permissions(): void
    {
        $user = User::factory()->inactive()->superAdmin()->create();

        $this->assertFalse($user->hasPermission(Permissions::DASHBOARD_VIEW));
    }

    public function test_permission_catalog_and_database_stay_in_sync(): void
    {
        $this->assertEqualsCanonicalizing(
            Permissions::all(),
            Permission::query()->pluck('name')->all(),
            'kosar:sync-permissions katalogdaki her yetkiyi yazmalı.',
        );
    }

    public function test_system_roles_are_seeded(): void
    {
        foreach (array_keys(Permissions::systemRoles()) as $role) {
            $this->assertDatabaseHas('roles', ['name' => $role, 'is_system' => true]);
        }
    }
}
