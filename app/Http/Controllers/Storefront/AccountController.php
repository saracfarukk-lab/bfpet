<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Services\Customers\CreditAccount;
use App\Services\Seo\SeoRenderer;
use App\Support\Geography\TurkishCities;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class AccountController extends Controller
{
    public function __construct(
        private readonly SeoRenderer $seo,
        private readonly CreditAccount $credit,
    ) {}

    public function show(): View
    {
        /** @var Customer $customer */
        $customer = auth('customer')->user();
        $customer->load([
            'orders' => fn ($query) => $query->latest('placed_at')->limit(5),
            'addresses',
        ]);

        return view('site.account.dashboard', [
            'customer' => $customer,
            'orderCount' => $customer->orders()->count(),
            'credit' => $this->credit->hasAccount($customer) ? $this->credit->summary($customer) : null,
            'seo' => $this->seo->utility('Hesabım', '/hesabim/'),
        ]);
    }

    public function orders(): View
    {
        /** @var Customer $customer */
        $customer = auth('customer')->user();

        $orders = $customer->orders()
            ->with('items')
            ->latest('placed_at')
            ->paginate(12);

        return view('site.account.orders', [
            'orders' => $orders,
            'seo' => $this->seo->utility('Siparişlerim', '/hesabim/siparisler/'),
        ]);
    }

    public function order(string $number): View
    {
        /** @var Customer $customer */
        $customer = auth('customer')->user();

        $order = $customer->orders()
            ->with(['items', 'statusHistory', 'shipments', 'notes' => fn ($query) => $query->where('is_customer_visible', true)])
            ->where('number', $number)
            ->firstOrFail();

        return view('site.account.order', [
            'order' => $order,
            'seo' => $this->seo->utility('Sipariş '.$order->number, '/hesabim/siparisler/'.$order->number.'/'),
        ]);
    }

    public function addresses(): View
    {
        /** @var Customer $customer */
        $customer = auth('customer')->user();

        return view('site.account.addresses', [
            'customer' => $customer,
            'addresses' => $customer->addresses()->orderByDesc('is_default')->get(),
            'cities' => TurkishCities::names(),
            'seo' => $this->seo->utility('Adreslerim', '/hesabim/adresler/'),
        ]);
    }

    public function storeAddress(Request $request): RedirectResponse
    {
        /** @var Customer $customer */
        $customer = auth('customer')->user();
        $data = $this->addressRules($request);

        if ($request->boolean('is_default')) {
            $customer->addresses()->where('type', $data['type'])->update(['is_default' => false]);
        }

        $customer->addresses()->create($data + ['country' => 'TR']);

        return back()->with('status', 'Adres kaydedildi.');
    }

    public function updateAddress(Request $request, CustomerAddress $address): RedirectResponse
    {
        $this->authorizeAddress($address);
        $data = $this->addressRules($request);

        if ($request->boolean('is_default')) {
            $address->customer->addresses()->where('type', $data['type'])->whereKeyNot($address->id)->update(['is_default' => false]);
        }

        $address->update($data + ['country' => 'TR']);

        return back()->with('status', 'Adres güncellendi.');
    }

    public function destroyAddress(CustomerAddress $address): RedirectResponse
    {
        $this->authorizeAddress($address);
        $address->delete();

        return back()->with('status', 'Adres silindi.');
    }

    public function profile(): View
    {
        return view('site.account.profile', [
            'customer' => auth('customer')->user(),
            'seo' => $this->seo->utility('Hesap bilgileri', '/hesabim/hesap/'),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        /** @var Customer $customer */
        $customer = auth('customer')->user();

        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['required', 'email', 'max:190', Rule::unique('customers', 'email')->ignore($customer->id)],
            'password' => ['nullable', 'confirmed', Password::min(8)],
        ]);

        $customer->fill([
            'first_name' => $data['first_name'],
            'last_name' => $data['last_name'],
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'],
        ]);

        if (filled($data['password'] ?? null)) {
            $customer->password = $data['password'];
        }

        $customer->save();

        return back()->with('status', 'Hesap bilgileri güncellendi.');
    }

    /**
     * @return array<string, mixed>
     */
    private function addressRules(Request $request): array
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['billing', 'shipping'])],
            'label' => ['nullable', 'string', 'max:120'],
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'company' => ['nullable', 'string', 'max:190'],
            'address_line_1' => ['required', 'string', 'max:500'],
            'address_line_2' => ['nullable', 'string', 'max:500'],
            'district' => ['nullable', 'string', 'max:120'],
            'city' => ['required', 'string', Rule::in(TurkishCities::names())],
            'postcode' => ['nullable', 'string', 'max:20'],
            'phone' => ['nullable', 'string', 'max:40'],
            'email' => ['nullable', 'email', 'max:190'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        $data['is_default'] = $request->boolean('is_default');

        return $data;
    }

    private function authorizeAddress(CustomerAddress $address): void
    {
        abort_unless($address->customer_id === auth('customer')->id(), 404);
    }
}
