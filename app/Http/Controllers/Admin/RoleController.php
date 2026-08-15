<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Support\Audit\ActivityLogger;
use App\Support\Auth\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(): View
    {
        return view('admin.roles.index', [
            'roles' => Role::query()
                ->withCount(['users', 'permissions'])
                ->orderBy('id')
                ->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.roles.create', [
            'grouped' => $this->groupedPermissions(),
            'selected' => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateRole($request);

        $role = Role::create([
            'name' => $data['name'],
            'label' => $data['label'],
            'description' => $data['description'] ?? null,
            'is_system' => false,
        ]);

        $role->permissions()->sync($data['permissions'] ?? []);

        $this->logger->log('role.created', "Rol oluşturuldu: {$role->name}", $role);

        return redirect()
            ->route('admin.roles.index')
            ->with('status', "{$role->label} oluşturuldu.");
    }

    public function edit(Role $role): View
    {
        return view('admin.roles.edit', [
            'role' => $role,
            'grouped' => $this->groupedPermissions(),
            'selected' => $role->permissions()->pluck('permissions.id')->all(),
        ]);
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $data = $this->validateRole($request, $role);

        $role->fill([
            // Sistem rollerinin makine adi degistirilemez; kod bu adlara dayanir.
            'name' => $role->is_system ? $role->name : $data['name'],
            'label' => $data['label'],
            'description' => $data['description'] ?? null,
        ])->save();

        if (! $role->isSuperAdmin()) {
            $role->permissions()->sync($data['permissions'] ?? []);
        }

        $this->logger->log('role.updated', "Rol güncellendi: {$role->name}", $role);

        return redirect()
            ->route('admin.roles.index')
            ->with('status', "{$role->label} güncellendi.");
    }

    public function destroy(Role $role): RedirectResponse
    {
        if ($role->is_system) {
            return back()->withErrors(['role' => 'Sistem rolleri silinemez.']);
        }

        if ($role->users()->exists()) {
            return back()->withErrors(['role' => 'Bu role atanmış kullanıcılar var. Önce rollerini değiştirin.']);
        }

        $name = $role->name;
        $role->delete();

        $this->logger->log('role.deleted', "Rol silindi: {$name}");

        return redirect()
            ->route('admin.roles.index')
            ->with('status', "{$name} silindi.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateRole(Request $request, ?Role $role = null): array
    {
        return $request->validate([
            'name' => [
                'required',
                'string',
                'max:60',
                'regex:/^[a-z0-9-]+$/',
                Rule::unique('roles', 'name')->ignore($role?->id),
            ],
            'label' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:500'],
            'permissions' => ['array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ], [
            'name.regex' => 'Makine adı yalnızca küçük harf, rakam ve tire içerebilir.',
        ]);
    }

    /**
     * @return array<string, Collection<int, Permission>>
     */
    private function groupedPermissions(): array
    {
        $permissions = Permission::query()->get()->keyBy('name');
        $grouped = [];

        foreach (Permissions::catalog() as $group => $items) {
            $collection = collect(array_keys($items))
                ->map(fn (string $name) => $permissions->get($name))
                ->filter()
                ->values();

            if ($collection->isNotEmpty()) {
                $grouped[$group] = $collection;
            }
        }

        return $grouped;
    }
}
