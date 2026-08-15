<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\Role;
use App\Models\User;
use App\Support\Audit\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): View
    {
        $users = User::query()
            ->with('roles')
            ->when($request->string('q')->trim()->value(), function ($query, string $term): void {
                $query->where(function ($q) use ($term): void {
                    $q->where('name', 'like', "%{$term}%")
                        ->orWhere('email', 'like', "%{$term}%");
                });
            })
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        return view('admin.users.index', ['users' => $users]);
    }

    public function create(): View
    {
        return view('admin.users.create', [
            'roles' => Role::query()->orderBy('id')->get(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
            'is_active' => (bool) ($data['is_active'] ?? false),
        ]);

        $user->roles()->sync($data['roles']);

        $this->logger->log('user.created', "Kullanıcı oluşturuldu: {$user->email}", $user, [
            'roles' => $user->roles()->pluck('name')->all(),
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('status', "{$user->name} oluşturuldu.");
    }

    public function edit(User $user): View
    {
        return view('admin.users.edit', [
            'user' => $user->load('roles'),
            'roles' => Role::query()->orderBy('id')->get(),
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $data = $request->validated();

        $isSelf = $request->user()?->is($user) === true;

        $user->fill([
            'name' => $data['name'],
            'email' => $data['email'],
            // Kullanici kendi hesabini pasife alip panelden kilitlenemesin.
            'is_active' => $isSelf ? true : (bool) ($data['is_active'] ?? false),
        ]);

        if (filled($data['password'] ?? null)) {
            $user->password = $data['password'];
        }

        $user->save();
        $user->roles()->sync($data['roles']);

        $this->logger->log('user.updated', "Kullanıcı güncellendi: {$user->email}", $user, [
            'roles' => $user->roles()->pluck('name')->all(),
            'password_changed' => filled($data['password'] ?? null),
        ]);

        return redirect()
            ->route('admin.users.index')
            ->with('status', "{$user->name} güncellendi.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($request->user()?->is($user)) {
            return back()->withErrors(['user' => 'Kendi hesabınızı silemezsiniz.']);
        }

        if ($user->isSuperAdmin() && $this->superAdminCount() <= 1) {
            return back()->withErrors(['user' => 'Sistemdeki son süper yönetici silinemez.']);
        }

        $email = $user->email;
        $user->delete();

        $this->logger->log('user.deleted', "Kullanıcı silindi: {$email}");

        return redirect()
            ->route('admin.users.index')
            ->with('status', "{$email} silindi.");
    }

    private function superAdminCount(): int
    {
        return User::query()
            ->whereHas('roles', fn ($query) => $query->where('name', Role::SUPER_ADMIN))
            ->count();
    }
}
