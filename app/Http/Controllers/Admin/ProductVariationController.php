<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\StockStatus;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariation;
use App\Support\Audit\ActivityLogger;
use App\Support\Auth\PricingAuthority;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Varyasyonlar urun formundan ayri bir ekranda yonetilir; tek formda
 * yonetmek hem dogrulamayi hem de kullanimi agirlastiriyordu.
 */
class ProductVariationController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Product $product): View
    {
        return view('admin.products.variations', [
            'product' => $product->load(['variations.image', 'productAttributes.attribute', 'productAttributes.values']),
            'variationAttributes' => $product->productAttributes->where('is_variation', true),
            'stockStatuses' => StockStatus::cases(),
            'canPrice' => PricingAuthority::allows(auth()->user()),
        ]);
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        $data = $this->validated($request, $product);

        if (! PricingAuthority::allows($request->user())) {
            $data = PricingAuthority::withoutPriceFields($data);
        }

        $variation = $product->variations()->create($data);

        $this->logger->log(
            'product_variation.created',
            "Varyasyon eklendi: {$product->name} · {$variation->label()}",
            $product,
        );

        return back()->with('status', 'Varyasyon eklendi.');
    }

    /**
     * Tablodaki tum satirlar tek gonderimde kaydedilir; stok ve fiyat
     * duzenlemesi genelde toplu yapiliyor.
     */
    public function updateMany(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'variations' => ['array'],
            'variations.*.id' => ['required', 'integer', Rule::exists('product_variations', 'id')->where('product_id', $product->id)],
            'variations.*.sku' => ['nullable', 'string', 'max:120'],
            'variations.*.regular_price' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
            'variations.*.sale_price' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
            'variations.*.stock_quantity' => ['nullable', 'integer', 'min:-99999', 'max:999999'],
            'variations.*.stock_status' => ['required', Rule::enum(StockStatus::class)],
            'variations.*.is_active' => ['boolean'],
            'variations.*.position' => ['nullable', 'integer', 'min:0', 'max:65535'],
        ]);

        DB::transaction(function () use ($product, $data, $request): void {
            $variations = $product->variations()->get()->keyBy('id');
            $canPrice = PricingAuthority::allows($request->user());

            foreach ($data['variations'] ?? [] as $row) {
                $payload = [
                    'sku' => $row['sku'] ?? null,
                    'stock_quantity' => $row['stock_quantity'] ?? 0,
                    'stock_status' => $row['stock_status'],
                    'is_active' => (bool) ($row['is_active'] ?? false),
                    'position' => $row['position'] ?? 0,
                ];

                if ($canPrice) {
                    $payload['regular_price'] = $row['regular_price'] ?? null;
                    $payload['sale_price'] = $row['sale_price'] ?? null;
                }

                $variations->get((int) $row['id'])?->update($payload);
            }
        });

        $this->logger->log('product_variation.updated', "Varyasyonlar güncellendi: {$product->name}", $product);

        return back()->with('status', 'Varyasyonlar güncellendi.');
    }

    public function destroy(Product $product, ProductVariation $variation): RedirectResponse
    {
        abort_unless($variation->product_id === $product->id, 404);

        $label = $variation->label();
        $variation->delete();

        $this->logger->log('product_variation.deleted', "Varyasyon silindi: {$product->name} · {$label}", $product);

        return back()->with('status', 'Varyasyon silindi.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, Product $product): array
    {
        $data = $request->validate([
            'sku' => ['nullable', 'string', 'max:120', 'unique:product_variations,sku'],
            'attribute_values' => ['required', 'array', 'min:1'],
            'attribute_values.*' => ['required', 'string', 'max:255'],
            'regular_price' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
            'sale_price' => ['nullable', 'numeric', 'min:0', 'max:9999999.99', 'lt:regular_price'],
            'stock_quantity' => ['nullable', 'integer', 'min:-99999', 'max:999999'],
            'stock_status' => ['required', Rule::enum(StockStatus::class)],
            'image_media_id' => ['nullable', 'integer', 'exists:media,id'],
        ], [
            'sale_price.lt' => 'İndirimli fiyat normal fiyattan düşük olmalı.',
        ]);

        return [
            ...$data,
            'stock_quantity' => $data['stock_quantity'] ?? 0,
            'position' => (int) $product->variations()->max('position') + 1,
        ];
    }
}
