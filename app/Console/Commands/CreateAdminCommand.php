<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use App\Support\Audit\ActivityLogger;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\select;
use function Laravel\Prompts\text;

class CreateAdminCommand extends Command
{
    protected $signature = 'kosar:create-admin
                            {--name= : Ad soyad}
                            {--email= : E-posta}
                            {--password= : Parola}
                            {--role= : Rol adi (varsayilan: super-admin)}';

    protected $description = 'Yonetim paneli kullanicisi olusturur';

    public function handle(ActivityLogger $logger): int
    {
        if (Role::query()->doesntExist()) {
            $this->warn('Roller bulunamadı, önce kosar:sync-permissions çalıştırılıyor.');
            $this->call(SyncPermissionsCommand::class);
        }

        $name = $this->option('name') ?: text('Ad soyad', required: true);
        $email = $this->option('email') ?: text('E-posta', required: true);
        $password = $this->option('password') ?: password('Parola', required: true);

        $roleName = $this->option('role') ?: select(
            'Rol',
            Role::query()->orderBy('id')->pluck('label', 'name')->all(),
            Role::SUPER_ADMIN,
        );

        $validator = Validator::make(
            compact('name', 'email', 'password', 'roleName'),
            [
                'name' => ['required', 'string', 'max:120'],
                'email' => ['required', 'email', 'max:190', 'unique:users,email'],
                'password' => ['required', 'string', 'min:12'],
                'roleName' => ['required', 'string', 'exists:roles,name'],
            ],
            [
                'password.min' => 'Panel parolası en az 12 karakter olmalı.',
            ],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::create([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'is_active' => true,
        ]);

        $role = Role::query()->where('name', $roleName)->firstOrFail();
        $user->roles()->sync([$role->id]);

        $logger->log('user.created', "Konsoldan kullanıcı oluşturuldu: {$user->email}", $user, [
            'role' => $role->name,
        ], $user);

        $this->info("Kullanıcı oluşturuldu: {$user->email} ({$role->label})");

        return self::SUCCESS;
    }
}
