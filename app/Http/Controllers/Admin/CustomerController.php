<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Support\Audit\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): View
    {
        $customers = Customer::query()
            ->withCount('orders')
            ->when($request->string('q')->value(), function (Builder $query, string $term): void {
                $query->where(function (Builder $q) use ($term): void {
                    $q->where('email', 'like', "%{$term}%")
                        ->orWhere('first_name', 'like', "%{$term}%")
                        ->orWhere('last_name', 'like', "%{$term}%")
                        ->orWhere('phone', 'like', "%{$term}%");
                });
            })
            ->when($request->filled('active'), fn (Builder $q) => $q->where('is_active', $request->boolean('active')))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.customers.index', compact('customers'));
    }

    public function show(Customer $customer): View
    {
        $customer->load(['addresses']);
        $customer->loadCount('orders');
        $customer->loadSum('orders', 'grand_total');
        $customer->setRelation(
            'orders',
            $customer->orders()->latest('placed_at')->limit(20)->get(),
        );

        return view('admin.customers.show', compact('customer'));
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
