<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CustomerGroup;
use App\Models\CustomerGroupPrice;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Support\Audit\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class CustomerGroupPriceController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request, CustomerGroup $customerGroup): View
    {
        $term = trim((string) $request->query('q', ''));

        $results = $term === ''
            ? collect()
            : Product::query()
                ->search($term)
                ->with('variations')
                ->orderBy('name')
                ->limit(20)
                ->get();

        return view('admin.customer-groups.prices', [
            'group' => $customerGroup,
            'term' => $term,
            'results' => $results,
            'prices' => $customerGroup->prices()
                ->with(['product', 'variation'])
                ->join('products', 'products.id', '=', 'customer_group_prices.product_id')
                ->orderBy('products.name')
                ->orderBy('customer_group_prices.variation_key')
                ->select('customer_group_prices.*')
                ->paginate(50)
                ->withQueryString(),
        ]);
    }

    public function store(Request $request, CustomerGroup $customerGroup): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'product_variation_id' => ['nullable', 'integer'],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999999'],
        ]);

        $product = Product::query()->findOrFail($data['product_id']);
        $variationId = filled($data['product_variation_id'] ?? null) ? (int) $data['product_variation_id'] : null;

        if ($variationId !== null && ! ProductVariation::query()
            ->whereKey($variationId)
            ->where('product_id', $product->id)
            ->exists()) {
            throw ValidationException::withMessages(['product_variation_id' => 'Varyasyon bu ürüne ait değil.']);
        }

        $row = CustomerGroupPrice::query()->updateOrCreate(
            [
                'customer_group_id' => $customerGroup->id,
                'product_id' => $product->id,
                'variation_key' => $variationId ?? 0,
            ],
            [
                'product_variation_id' => $variationId,
                'price' => round((float) $data['price'], 2),
            ],
        );

        $this->logger->log(
            'customer_group.price_saved',
            "«{$customerGroup->name}» için özel fiyat: {$product->name} = {$row->price}",
            $customerGroup,
        );

        return back()->with('status', "«{$product->name}» için özel fiyat kaydedildi.");
    }

    public function destroy(CustomerGroup $customerGroup, CustomerGroupPrice $price): RedirectResponse
    {
        $name = $price->product?->name ?? 'Ürün';
        $price->delete();

        $this->logger->log('customer_group.price_deleted', "«{$customerGroup->name}» özel fiyatı silindi: {$name}", $customerGroup);

        return back()->with('status', "«{$name}» özel fiyatı silindi.");
    }
}
