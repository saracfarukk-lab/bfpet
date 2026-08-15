<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\Auth\Permissions;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'is_active' => true,
            'remember_token' => Str::random(10),
        ];
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }

    public function superAdmin(): static
    {
        return $this->afterCreating(function (User $user): void {
            $user->roles()->syncWithoutDetaching([$this->roleId(Role::SUPER_ADMIN)]);
            $user->forgetPermissionCache();
        });
    }

    /**
     * Yalnizca verilen yetkilere sahip, teste ozel bir rol atar.
     *
     * @param  list<string>  $permissions
     */
    public function withPermissions(array $permissions): static
    {
        return $this->afterCreating(function (User $user) use ($permissions): void {
            $role = Role::query()->create([
                'name' => 'test-'.Str::lower(Str::random(10)),
                'label' => 'Test rolü',
                'is_system' => false,
            ]);

            $role->permissions()->sync(
                Permission::query()->whereIn('name', $permissions)->pluck('id')
            );

            $user->roles()->syncWithoutDetaching([$role->id]);
            $user->forgetPermissionCache();
        });
    }

    private function roleId(string $name): int
    {
        $role = Role::query()->firstOrCreate(
            ['name' => $name],
            [
                'label' => Permissions::systemRoles()[$name]['label'] ?? $name,
                'is_system' => true,
            ],
        );

        return (int) $role->id;
    }
}
