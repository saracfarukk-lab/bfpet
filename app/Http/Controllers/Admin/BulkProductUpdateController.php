<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\ProductStatus;
use App\Enums\StockStatus;
use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\ProductCategory;
use App\Services\Catalog\BulkProductUpdateService;
use App\Support\Audit\ActivityLogger;
use App\Support\Auth\PricingAuthority;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class BulkProductUpdateController extends Controller
{
    public function __construct(
        private readonly BulkProductUpdateService $bulk,
        private readonly ActivityLogger $logger,
    ) {}

    public function index(): View
    {
        return view('admin.products.bulk-update', [
            'brands' => Brand::query()->orderBy('name')->get(),
            'categories' => ProductCategory::query()->orderBy('path')->get(),
            'statuses' => ProductStatus::cases(),
            'stockStatuses' => StockStatus::cases(),
            'canPrice' => PricingAuthority::allows(auth()->user()),
        ]);
    }

    public function preview(Request $request): JsonResponse
    {
        return response()->json([
            'count' => $this->bulk->countMatching($this->filters($request)),
        ]);
    }

    public function apply(Request $request): RedirectResponse
    {
        $request->validate([
            'confirm' => ['accepted'],
            'status' => ['nullable', Rule::enum(ProductStatus::class)],
            'brand_id' => ['nullable', 'integer', 'exists:brands,id'],
            'category_id' => ['nullable', 'integer', 'exists:product_categories,id'],
            'regular_price' => ['nullable', 'numeric', 'min:0'],
            'sale_price' => ['nullable', 'numeric', 'min:0'],
            'stock_quantity' => ['nullable', 'integer', 'min:0'],
            'stock_status' => ['nullable', Rule::enum(StockStatus::class)],
            'clear_sale' => ['sometimes', 'boolean'],
        ]);

        try {
            $stats = $this->bulk->apply($this->filters($request), $this->actions($request));
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['bulk' => $exception->getMessage()])->withInput();
        }

        $this->logger->log(
            'products.bulk_updated',
            "Toplu güncelleme: {$stats['updated']} / {$stats['matched']} ürün",
        );

        return redirect()
            ->route('admin.products.bulk-update')
            ->with('status', "{$stats['matched']} ürün eşleşti, {$stats['updated']} güncellendi.");
    }

    public function applyCsv(Request $request): RedirectResponse
    {
        $request->validate([
            'csv' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
            'confirm' => ['accepted'],
        ]);

        $handle = fopen($request->file('csv')->getRealPath(), 'r');
        if ($handle === false) {
            return back()->withErrors(['csv' => 'CSV okunamadı.']);
        }

        $header = fgetcsv($handle) ?: [];
        $header = array_map(fn ($h) => Str::of((string) $h)->lower()->trim()->toString(), $header);
        $updated = 0;

        while (($row = fgetcsv($handle)) !== false) {
            if (count($row) < count($header)) {
                continue;
            }
            $data = @array_combine($header, array_slice($row, 0, count($header)));
            if ($data === false) {
                continue;
            }

            $product = null;
            if (! empty($data['id'])) {
                $product = \App\Models\Product::query()->find((int) $data['id']);
            } elseif (! empty($data['sku'])) {
                $product = \App\Models\Product::query()->where('sku', $data['sku'])->first();
            }

            if (! $product) {
                continue;
            }

            $payload = [];
            foreach (['regular_price', 'sale_price', 'stock_quantity'] as $field) {
                if (array_key_exists($field, $data) && $data[$field] !== '' && $data[$field] !== null) {
                    $payload[$field] = $data[$field];
                }
            }
            if (! PricingAuthority::allows($request->user())) {
                unset($payload['regular_price'], $payload['sale_price']);
            }
            if (! empty($data['status'])) {
                $payload['status'] = $data['status'];
            }
            if ($payload !== []) {
                $product->update($payload);
                $updated++;
            }
        }

        fclose($handle);
        $this->logger->log('products.bulk_csv', "CSV ile {$updated} ürün güncellendi");

        return back()->with('status', "CSV uygulandı: {$updated} ürün güncellendi.");
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(Request $request): array
    {
        return [
            'q' => $request->string('q')->value(),
            'status' => $request->string('filter_status')->value(),
            'brand_id' => $request->input('filter_brand_id'),
            'category_id' => $request->input('filter_category_id'),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function actions(Request $request): array
    {
        $actions = [
            'status' => $request->input('status'),
            'brand_id' => $request->input('brand_id'),
            'category_id' => $request->input('category_id'),
            'regular_price' => $request->input('regular_price'),
            'sale_price' => $request->input('sale_price'),
            'stock_quantity' => $request->input('stock_quantity'),
            'stock_status' => $request->input('stock_status'),
            'clear_sale' => $request->boolean('clear_sale'),
        ];

        if (! PricingAuthority::allows($request->user())) {
            unset($actions['regular_price'], $actions['sale_price'], $actions['clear_sale']);
        }

        return $actions;
    }
}
