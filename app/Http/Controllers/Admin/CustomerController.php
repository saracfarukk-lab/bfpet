<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Services\Customers\CreditAccount;
use App\Services\Customers\CustomerProfileBuilder;
use App\Services\Notifications\DealerApprovalNotifier;
use App\Support\Admin\CsvExporter;
use App\Support\Audit\ActivityLogger;
use App\Support\Dealer\DealerAccess;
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
        private readonly DealerApprovalNotifier $dealerNotifier,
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
            'pendingCount' => Customer::query()->where('approval_status', Customer::APPROVAL_PENDING)->count(),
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
            ['id', 'email', 'first_name', 'last_name', 'phone', 'company_name', 'tax_office', 'tax_number', 'approval_status', 'is_active', 'accepts_marketing', 'groups', 'orders_count', 'orders_sum', 'created_at', 'last_login_at'],
            function (callable $write) use ($query): void {
                $query->chunk(200, function ($customers) use ($write): void {
                    foreach ($customers as $customer) {
                        $write([
                            $customer->id,
                            $customer->email,
                            $customer->first_name,
                            $customer->last_name,
                            $customer->phone,
                            $customer->company_name,
                            $customer->tax_office,
                            $customer->tax_number,
                            $customer->approval_status,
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
                        ->orWhere('phone', 'like', "%{$term}%")
                        ->orWhere('company_name', 'like', "%{$term}%")
                        ->orWhere('tax_number', 'like', "%{$term}%");
                });
            })
            ->when(
                in_array($request->string('approval')->value(), array_keys(Customer::APPROVAL_LABELS), true),
                fn (Builder $q) => $q->where('approval_status', $request->string('approval')->value()),
            )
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

    public function approve(Request $request, Customer $customer): RedirectResponse
    {
        if ($customer->isApproved()) {
            return back()->with('status', 'Bayi hesabı zaten onaylı.');
        }

        $customer->forceFill([
            'approval_status' => Customer::APPROVAL_APPROVED,
            'approved_at' => now(),
            'approved_by' => $request->user()?->getKey(),
            'is_active' => true,
        ])->save();

        $customer->groups()->syncWithoutDetaching([DealerAccess::dealerGroup()->getKey()]);

        $this->logger->log(
            'customer.dealer_approved',
            "Bayi onaylandı: {$customer->email}",
            $customer,
        );

        $this->dealerNotifier->approved($customer);

        return back()->with('status', 'Bayi hesabı onaylandı.');
    }

    public function reject(Customer $customer): RedirectResponse
    {
        $customer->forceFill([
            'approval_status' => Customer::APPROVAL_REJECTED,
            'approved_at' => null,
            'approved_by' => null,
        ])->save();

        $dealerGroup = CustomerGroup::query()->where('slug', config('kosar.dealer.group_slug', 'bayi'))->first();

        if ($dealerGroup !== null) {
            $customer->groups()->detach($dealerGroup->getKey());
        }

        $this->logger->log(
            'customer.dealer_rejected',
            "Bayi başvurusu reddedildi: {$customer->email}",
            $customer,
        );

        return back()->with('status', 'Bayi başvurusu reddedildi.');
    }
}
