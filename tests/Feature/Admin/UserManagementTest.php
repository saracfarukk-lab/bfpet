<?php

declare(strict_types=1);

namespace Tests\Feature\Admin;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->superAdmin()->create();
    }

    private function roleId(string $name): int
    {
        return (int) Role::query()->where('name', $name)->value('id');
    }

    public function test_admin_can_create_a_user(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.users.store'), [
                'name' => 'Depo Sorumlusu',
                'email' => 'depo@kosargrup.com',
                'password' => 'CokGizliParola123',
                'password_confirmation' => 'CokGizliParola123',
                'is_active' => '1',
                'roles' => [$this->roleId('depo')],
            ])
            ->assertRedirect(route('admin.users.index'));

        $user = User::query()->where('email', 'depo@kosargrup.com')->firstOrFail();

        $this->assertTrue($user->is_active);
        $this->assertTrue($user->hasRole('depo'));
        $this->assertDatabaseHas('activity_logs', ['event' => 'user.created']);
    }

    public function test_short_passwords_are_rejected(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.users.store'), [
                'name' => 'Zayıf Parola',
                'email' => 'zayif@kosargrup.com',
                'password' => 'kisa1',
                'password_confirmation' => 'kisa1',
                'roles' => [$this->roleId('depo')],
            ])
            ->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => 'zayif@kosargrup.com']);
    }

    public function test_at_least_one_role_is_required(): void
    {
        $this->actingAs($this->admin())
            ->post(route('admin.users.store'), [
                'name' => 'Rolsüz',
                'email' => 'rolsuz@kosargrup.com',
                'password' => 'CokGizliParola123',
                'password_confirmation' => 'CokGizliParola123',
                'roles' => [],
            ])
            ->assertSessionHasErrors('roles');
    }

    public function test_password_is_left_untouched_when_the_field_is_blank(): void
    {
        $target = User::factory()->create(['password' => 'MevcutParola123']);
        $originalHash = $target->password;

        $this->actingAs($this->admin())
            ->put(route('admin.users.update', $target), [
                'name' => 'Yeni Ad',
                'email' => $target->email,
                'password' => '',
                'password_confirmation' => '',
                'is_active' => '1',
                'roles' => [$this->roleId('satis')],
            ])
            ->assertRedirect(route('admin.users.index'));

        $target->refresh();

        $this->assertSame('Yeni Ad', $target->name);
        $this->assertSame($originalHash, $target->password);
        $this->assertTrue(Hash::check('MevcutParola123', $target->password));
    }

    public function test_admin_cannot_deactivate_their_own_account(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->put(route('admin.users.update', $admin), [
                'name' => $admin->name,
                'email' => $admin->email,
                'is_active' => '0',
                'roles' => [$this->roleId(Role::SUPER_ADMIN)],
            ]);

        $this->assertTrue($admin->refresh()->is_active);
    }

    public function test_admin_cannot_delete_their_own_account(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertSessionHasErrors('user');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_the_last_super_admin_cannot_be_deleted(): void
    {
        $admin = $this->admin();
        $other = User::factory()->superAdmin()->create();

        // Iki super admin varken silme calisir.
        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $other))
            ->assertRedirect(route('admin.users.index'));

        $survivor = User::factory()->create();
        $survivor->roles()->sync([$this->roleId('satis')]);

        $this->actingAs($admin)
            ->delete(route('admin.users.destroy', $admin))
            ->assertSessionHasErrors('user');

        $this->assertDatabaseHas('users', ['id' => $admin->id]);
    }

    public function test_email_must_be_unique(): void
    {
        $existing = User::factory()->create(['email' => 'ayni@kosargrup.com']);

        $this->actingAs($this->admin())
            ->post(route('admin.users.store'), [
                'name' => 'Kopya',
                'email' => $existing->email,
                'password' => 'CokGizliParola123',
                'password_confirmation' => 'CokGizliParola123',
                'roles' => [$this->roleId('depo')],
            ])
            ->assertSessionHasErrors('email');
    }
}
