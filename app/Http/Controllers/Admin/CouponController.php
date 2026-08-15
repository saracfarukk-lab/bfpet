<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Coupon;
use App\Support\Audit\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CouponController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(): View
    {
        return view('admin.coupons.index', [
            'coupons' => Coupon::query()->latest('id')->paginate(30),
        ]);
    }

    public function create(): View
    {
        return view('admin.coupons.create', ['coupon' => new Coupon]);
    }

    public function store(Request $request): RedirectResponse
    {
        $coupon = Coupon::query()->create($this->validated($request));

        $this->logger->log('coupon.created', "Kupon eklendi: {$coupon->code}", $coupon);

        return redirect()->route('admin.coupons.index')->with('status', 'Kupon eklendi.');
    }

    public function edit(Coupon $coupon): View
    {
        return view('admin.coupons.edit', compact('coupon'));
    }

    public function update(Request $request, Coupon $coupon): RedirectResponse
    {
        $coupon->update($this->validated($request, $coupon));

        $this->logger->log('coupon.updated', "Kupon güncellendi: {$coupon->code}", $coupon);

        return redirect()->route('admin.coupons.index')->with('status', 'Kupon güncellendi.');
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        $code = $coupon->code;
        $coupon->delete();

        $this->logger->log('coupon.deleted', "Kupon silindi: {$code}");

        return redirect()->route('admin.coupons.index')->with('status', 'Kupon silindi.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Coupon $coupon = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:60', Rule::unique('coupons', 'code')->ignore($coupon?->id)],
            'description' => ['nullable', 'string', 'max:255'],
            'type' => ['required', Rule::in(['percent', 'fixed_cart', 'fixed_product', 'free_shipping'])],
            'amount' => ['required', 'numeric', 'min:0'],
            'minimum_total' => ['nullable', 'numeric', 'min:0'],
            'grants_free_shipping' => ['boolean'],
            'usage_limit' => ['nullable', 'integer', 'min:1'],
            'is_active' => ['boolean'],
            'starts_at' => ['nullable', 'date'],
            'expires_at' => ['nullable', 'date', 'after:starts_at'],
        ]);

        $data['code'] = strtoupper(trim($data['code']));
        $data['grants_free_shipping'] = $request->boolean('grants_free_shipping');
        $data['is_active'] = $request->boolean('is_active', true);

        return $data;
    }
}
