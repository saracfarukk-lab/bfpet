<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomerGroup;
use App\Support\Audit\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerGroupController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(): View
    {
        CustomerGroup::ensureDefaults();

        return view('admin.customer-groups.index', [
            'groups' => CustomerGroup::query()
                ->withCount(['customers', 'prices'])
                ->orderBy('position')
                ->orderBy('name')
                ->get(),
            'colors' => $this->colors(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $group = CustomerGroup::query()->create($data);

        $this->logger->log('customer_group.created', "Müşteri grubu oluşturuldu: {$group->name}", $group);

        return back()->with('status', "«{$group->name}» grubu oluşturuldu.");
    }

    public function update(Request $request, CustomerGroup $customerGroup): RedirectResponse
    {
        $data = $this->validated($request, $customerGroup);
        $customerGroup->update($data);

        $this->logger->log('customer_group.updated', "Müşteri grubu güncellendi: {$customerGroup->name}", $customerGroup);

        return back()->with('status', "«{$customerGroup->name}» güncellendi.");
    }

    public function destroy(CustomerGroup $customerGroup): RedirectResponse
    {
        $name = $customerGroup->name;
        $customerGroup->customers()->detach();
        $customerGroup->delete();

        $this->logger->log('customer_group.deleted', "Müşteri grubu silindi: {$name}");

        return back()->with('status', "«{$name}» silindi.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?CustomerGroup $group = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => [
                'nullable', 'string', 'max:120', 'regex:/^[a-z0-9-]+$/',
                Rule::unique('customer_groups', 'slug')->ignore($group?->id),
            ],
            'description' => ['nullable', 'string', 'max:500'],
            'badge_color' => ['required', Rule::in(array_keys($this->colors()))],
            'is_active' => ['sometimes', 'boolean'],
            'position' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'discount_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);

        $data['slug'] = filled($data['slug'] ?? null)
            ? $data['slug']
            : CustomerGroup::makeSlug($data['name'], $group?->id);
        $data['is_active'] = $request->boolean('is_active', true);
        $data['position'] = (int) ($data['position'] ?? 0);
        $data['discount_rate'] = round((float) ($data['discount_rate'] ?? 0), 2);

        return $data;
    }

    /**
     * @return array<string, string>
     */
    private function colors(): array
    {
        return [
            'ink' => 'Gri',
            'emerald' => 'Yeşil',
            'amber' => 'Amber',
            'blue' => 'Mavi',
            'red' => 'Kırmızı',
        ];
    }
}
