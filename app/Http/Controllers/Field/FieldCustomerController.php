<?php

declare(strict_types=1);

namespace App\Http\Controllers\Field;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Field\FieldCustomerRequest;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Services\Field\FieldCustomerWriter;
use App\Support\Audit\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FieldCustomerController extends Controller
{
    public function __construct(
        private readonly FieldCustomerWriter $writer,
        private readonly ActivityLogger $logger,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $customers = Customer::query()
            ->where('is_active', true)
            ->where('approval_status', '!=', Customer::APPROVAL_REJECTED)
            ->when($search !== '', fn (Builder $query) => $this->search($query, $search))
            ->with(['addresses'])
            ->withMax('orders', 'placed_at')
            ->orderByRaw('orders_max_placed_at IS NULL')
            ->orderByDesc('orders_max_placed_at')
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        $today = Order::query()
            ->where('created_via', 'field')
            ->where('created_by_user_id', $request->user()->id)
            ->where('placed_at', '>=', now((string) config('kosar.field.timezone'))->startOfDay()->utc())
            ->whereNotIn('status', [OrderStatus::Cancelled, OrderStatus::Failed, OrderStatus::Refunded])
            ->latest('id')
            ->get();

        return view('field.index', [
            'customers' => $customers,
            'search' => $search,
            'today' => $today,
        ]);
    }

    public function create(): View
    {
        return view('field.customer-form', ['customer' => null, 'address' => null]);
    }

    public function store(FieldCustomerRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $existing = filled($data['tax_number'] ?? null)
            ? Customer::query()->where('tax_number', $data['tax_number'])->first()
            : null;

        if ($existing !== null) {
            if (! $existing->is_active || $existing->isRejected()) {
                return back()->withInput()->withErrors([
                    'tax_number' => 'Bu vergi numarasıyla kapalı bir cari var. Ofisle görüşün.',
                ]);
            }

            return redirect()->route('field.orders.create', $existing)
                ->with('status', 'Bu vergi numarası zaten kayıtlı, mevcut cari açıldı.');
        }

        $customer = $this->writer->create($data, $request->user());

        $this->logger->log('field.customer_created', "Sahada cari açıldı: {$customer->displayName()}", $customer);

        return redirect()->route('field.orders.create', $customer)
            ->with('status', 'Cari kaydedildi. Siparişi girebilirsiniz.');
    }

    public function edit(Customer $customer): View
    {
        return view('field.customer-form', [
            'customer' => $customer,
            'address' => $customer->defaultAddress(CustomerAddress::TYPE_SHIPPING) ?? $customer->addresses()->first(),
        ]);
    }

    public function update(FieldCustomerRequest $request, Customer $customer): RedirectResponse
    {
        $this->writer->update($customer, $request->validated());

        $this->logger->log('field.customer_updated', "Sahada cari güncellendi: {$customer->displayName()}", $customer);

        return redirect()->route('field.orders.create', $customer)->with('status', 'Cari bilgileri güncellendi.');
    }

    /**
     * SQLite LIKE yalnızca ASCII harflerde büyük/küçük duyarsızdır; Türkçe
     * harfler için kelimenin küçük, büyük ve baş harfi büyük hali aranır.
     *
     * @param  Builder<Customer>  $query
     */
    private function search(Builder $query, string $term): void
    {
        $lower = mb_strtolower(strtr($term, ['I' => 'ı', 'İ' => 'i']));
        $upper = mb_strtoupper(strtr($term, ['i' => 'İ', 'ı' => 'I']));
        $title = mb_substr($upper, 0, 1).mb_substr($lower, 1);

        $query->where(function (Builder $q) use ($term, $lower, $upper, $title): void {
            foreach (array_unique([$term, $lower, $upper, $title]) as $variant) {
                $like = '%'.addcslashes($variant, '%_\\').'%';

                foreach (['company_name', 'first_name', 'last_name', 'phone', 'tax_number'] as $column) {
                    $q->orWhereRaw("{$column} LIKE ? ESCAPE '\\'", [$like]);
                }
            }
        });
    }
}
