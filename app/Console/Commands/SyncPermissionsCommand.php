<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Permission;
use App\Models\Role;
use App\Support\Auth\Permissions;
use Illuminate\Console\Command;

class SyncPermissionsCommand extends Command
{
    protected $signature = 'kosar:sync-permissions {--prune : Katalogda olmayan yetkileri sil}';

    protected $description = 'Yetki katalogunu ve sistem rollerini veritabanina isler';

    public function handle(): int
    {
        $created = 0;

        foreach (Permissions::catalog() as $group => $permissions) {
            foreach ($permissions as $name => $label) {
                $permission = Permission::query()->firstOrNew(['name' => $name]);
                $wasNew = ! $permission->exists;

                $permission->fill(['group' => $group, 'label' => $label])->save();

                $created += $wasNew ? 1 : 0;
            }
        }

        $this->info("Yetkiler işlendi. Yeni: {$created}, toplam: ".count(Permissions::all()));

        if ($this->option('prune')) {
            $removed = Permission::query()->whereNotIn('name', Permissions::all())->delete();
            $this->info("Katalog dışı {$removed} yetki silindi.");
        }

        foreach (Permissions::systemRoles() as $name => $definition) {
            $role = Role::query()->firstOrNew(['name' => $name]);

            $role->fill([
                'label' => $definition['label'],
                'description' => $definition['description'],
                'is_system' => true,
            ])->save();

            // Super admin yetki kontrolunden muaf oldugu icin pivot tutmayiz.
            if ($definition['permissions'] === '*') {
                continue;
            }

            $role->permissions()->sync(
                Permission::query()->whereIn('name', $definition['permissions'])->pluck('id')
            );
        }

        $this->info('Sistem rolleri güncellendi: '.implode(', ', array_keys(Permissions::systemRoles())));

        return self::SUCCESS;
    }
}
