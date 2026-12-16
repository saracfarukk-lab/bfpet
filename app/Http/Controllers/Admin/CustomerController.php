<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Services\Customers\CreditAccount;
use App\Services\Customers\CustomerProfileBuilder;
use App\Support\Admin\CsvExporter;
use App\Support\Audit\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerController extends Controller
{
    public function __construct(
        private readonly ActivityLogger $logger,
        private readonly CustomerProfileBuilder $profiles,
        private readonly CreditAccount $credit,
    ) {}

    public function index(Request $request): View
    {
        CustomerGroup::ensureDefaults();

        $customers = $this->filteredCustomers($request)
            ->with(['groups'])
            ->withCount('orders')
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.customers.index', [
            'customers' => $customers,
            'groups' => CustomerGroup::query()->where('is_active', true)->orderBy('position')->orderBy('name')->get(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->filteredCustomers($request)
            ->with(['groups'])
            ->withCount('orders')
            ->withSum('orders', 'grand_total')
            ->latest('id');

        return CsvExporter::download(
            'musteriler-'.now()->format('Ymd-His').'.csv',
            ['id', 'email', 'first_name', 'last_name', 'phone', 'is_active', 'accepts_marketing', 'groups', 'orders_count', 'orders_sum', 'created_at', 'last_login_at'],
            function (callable $write) use ($query): void {
                $query->chunk(200, function ($customers) use ($write): void {
                    foreach ($customers as $customer) {
                        $write([
                            $customer->id,
                            $customer->email,
                            $customer->first_name,
                            $customer->last_name,
                            $customer->phone,
                            $customer->is_active ? '1' : '0',
                            $customer->accepts_marketing ? '1' : '0',
                            $customer->groups->pluck('name')->implode('|'),
                            $customer->orders_count,
                            $customer->orders_sum_grand_total,
                            optional($customer->created_at)?->format('Y-m-d H:i:s'),
                            optional($customer->last_login_at)?->format('Y-m-d H:i:s'),
                        ]);
                    }
                });
            },
        );
    }

    /**
     * @return Builder<Customer>
     */
    private function filteredCustomers(Request $request): Builder
    {
        return Customer::query()
            ->when($request->string('q')->value(), function (Builder $query, string $term): void {
                $query->where(function (Builder $q) use ($term): void {
                    $q->where('email', 'like', "%{$term}%")
                        ->orWhere('first_name', 'like', "%{$term}%")
                        ->orWhere('last_name', 'like', "%{$term}%")
                        ->orWhere('phone', 'like', "%{$term}%");
                });
            })
            ->when($request->filled('active'), fn (Builder $q) => $q->where('is_active', $request->boolean('active')))
            ->when($request->filled('group'), fn (Builder $q) => $q->whereHas(
                'groups',
                fn (Builder $g) => $g->whereKey($request->integer('group')),
            ));
    }

    public function show(Customer $customer): View
    {
        CustomerGroup::ensureDefaults();
        $customer->load(['addresses', 'groups']);
        $profile = $this->profiles->build($customer);

        return view('admin.customers.show', [
            'customer' => $customer,
            'profile' => $profile,
            'credit' => $this->credit->summary($customer),
            'groups' => CustomerGroup::query()->where('is_active', true)->orderBy('position')->orderBy('name')->get(),
        ]);
    }

    public function syncGroups(Request $request, Customer $customer): RedirectResponse
    {
        $data = $request->validate([
            'groups' => ['nullable', 'array'],
            'groups.*' => ['integer', 'exists:customer_groups,id'],
        ]);

        $customer->groups()->sync($data['groups'] ?? []);

        $this->logger->log(
            'customer.groups',
            "Müşteri grupları güncellendi: {$customer->email}",
            $customer,
            ['groups' => $data['groups'] ?? []],
        );

        return back()->with('status', 'Müşteri grupları kaydedildi.');
    }

    public function updateCreditLimit(Request $request, Customer $customer): RedirectResponse
    {
        $data = $request->validate([
            'credit_limit' => ['required', 'numeric', 'min:0', 'max:9999999999'],
        ]);

        $before = (float) $customer->credit_limit;
        $customer->update(['credit_limit' => round((float) $data['credit_limit'], 2)]);

        $this->logger->log(
            'customer.credit_limit',
            "Cari limit güncellendi: {$customer->email} ({$before} → {$customer->credit_limit})",
            $customer,
        );

        return back()->with('status', 'Cari limit kaydedildi.');
    }

    public function updateNote(Request $request, Customer $customer): RedirectResponse
    {
        $data = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:5000'],
        ]);

        $customer->update([
            'admin_note' => filled($data['admin_note'] ?? null) ? trim((string) $data['admin_note']) : null,
        ]);

        $this->logger->log(
            'customer.note',
            "Müşteri notu güncellendi: {$customer->email}",
            $customer,
        );

        return back()->with('status', 'Müşteri notu kaydedildi.');
    }

    public function toggle(Customer $customer): RedirectResponse
    {
        $customer->update(['is_active' => ! $customer->is_active]);

        $this->logger->log(
            'customer.toggle',
            $customer->is_active ? "Müşteri açıldı: {$customer->email}" : "Müşteri kapatıldı: {$customer->email}",
            $customer,
        );

        return back()->with('status', $customer->is_active ? 'Müşteri hesabı açıldı.' : 'Müşteri hesabı kapatıldı.');
    }

    public function toggleMarketing(Customer $customer): RedirectResponse
    {
        $customer->update(['accepts_marketing' => ! $customer->accepts_marketing]);

        $this->logger->log(
            'customer.marketing',
            $customer->accepts_marketing
                ? "Pazarlama izni açıldı: {$customer->email}"
                : "Pazarlama izni kapatıldı: {$customer->email}",
            $customer,
        );

        return back()->with('status', $customer->accepts_marketing ? 'Pazarlama izni verildi.' : 'Pazarlama izni kapatıldı.');
    }
}
