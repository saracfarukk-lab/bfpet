<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\ProductStatus;
use App\Enums\ProductType;
use App\Enums\StockStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Models\Attribute;
use App\Models\Brand;
use App\Models\Media;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductTag;
use App\Services\Catalog\ProductHistory;
use App\Services\Catalog\ProductWriter;
use App\Support\Admin\CsvExporter;
use App\Support\Audit\ActivityLogger;
use App\Support\Auth\PricingAuthority;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ProductController extends Controller
{
    public function __construct(
        private readonly ProductWriter $writer,
        private readonly ActivityLogger $logger,
    ) {}

    public function index(Request $request): View
    {
        $products = Product::query()
            ->with(['brand', 'media'])
            ->withCount('variations')
            ->when($request->string('q')->value(), function (Builder $query, string $term): void {
                $query->where(function (Builder $q) use ($term): void {
                    $q->where('name', 'like', "%{$term}%")
                        ->orWhere('sku', 'like', "%{$term}%")
                        ->orWhere('slug', 'like', "%{$term}%");
                });
            })
            ->when($request->filled('status'), fn (Builder $q) => $q->where('status', $request->string('status')))
            ->when($request->filled('brand'), fn (Builder $q) => $q->where('brand_id', $request->integer('brand')))
            ->when($request->filled('category'), fn (Builder $q) => $q->whereHas(
                'categories',
                fn (Builder $c) => $c->whereKey($request->integer('category')),
            ))
            ->when($request->boolean('low_stock'), fn (Builder $q) => $q
                ->where('manage_stock', true)
                ->whereNotNull('low_stock_threshold')
                ->whereColumn('stock_quantity', '<=', 'low_stock_threshold'))
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'brands' => Brand::query()->orderBy('name')->get(),
            'categories' => ProductCategory::query()->orderBy('path')->get(),
            'statuses' => ProductStatus::cases(),
            'statusCounts' => $this->statusCounts(),
            'lowStockCount' => Product::query()
                ->where('manage_stock', true)
                ->whereNotNull('low_stock_threshold')
                ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
                ->count(),
            'hasActiveFilters' => $request->filled('q')
                || $request->filled('status')
                || $request->filled('brand')
                || $request->filled('category')
                || $request->boolean('low_stock'),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filename = 'urunler-'.now()->format('Ymd-His').'.csv';

        $query = Product::query()
            ->with('brand')
            ->when($request->string('q')->value(), function (Builder $query, string $term): void {
                $query->where(function (Builder $q) use ($term): void {
                    $q->where('name', 'like', "%{$term}%")
                        ->orWhere('sku', 'like', "%{$term}%");
                });
            })
            ->when($request->filled('status'), fn (Builder $q) => $q->where('status', $request->string('status')))
            ->when($request->filled('brand'), fn (Builder $q) => $q->where('brand_id', $request->integer('brand')))
            ->when($request->filled('category'), fn (Builder $q) => $q->whereHas(
                'categories',
                fn (Builder $c) => $c->whereKey($request->integer('category')),
            ))
            ->orderBy('id');

        return CsvExporter::download(
            $filename,
            ['id', 'sku', 'name', 'slug', 'status', 'brand', 'regular_price', 'sale_price', 'stock_quantity', 'stock_status'],
            function (callable $write) use ($query): void {
                $query->chunk(200, function ($products) use ($write): void {
                    foreach ($products as $product) {
                        $write([
                            $product->id,
                            $product->sku,
                            $product->name,
                            $product->slug,
                            $product->status?->value ?? $product->status,
                            $product->brand?->name,
                            $product->regular_price,
                            $product->sale_price,
                            $product->stock_quantity,
                            $product->stock_status?->value ?? $product->stock_status,
                        ]);
                    }
                });
            },
        );
    }

    public function create(): View
    {
        $product = new Product;

        return view('admin.products.create', $this->formData($product));
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = $this->writer->create(
            PricingAuthority::applyToPayload($request->user(), $request->validated()),
            $request->user()->id,
        );

        $this->logger->log('product.created', "Ürün oluşturuldu: {$product->name}", $product);

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('status', "{$product->name} oluşturuldu.");
    }

    public function edit(Product $product): View
    {
        $product->load(['categories', 'tags', 'media', 'productAttributes.values', 'seoMeta', 'variations', 'marketplaceStates']);

        return view('admin.products.edit', array_merge($this->formData($product), [
            'recentChanges' => app(ProductHistory::class)->recentChanges($product, 6),
        ]));
    }

    public function history(Product $product, ProductHistory $history): View
    {
        return view('admin.products.history', [
            'product' => $product,
            'timeline' => $history->timeline($product),
        ]);
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $previousSlug = $product->slug;

        $this->writer->update(
            $product,
            PricingAuthority::applyToPayload($request->user(), $request->validated()),
            $request->user()->id,
        );
        $product->refresh();

        $message = "{$product->name} güncellendi.";

        if ($previousSlug !== $product->slug) {
            $message .= " Adres değişti; /urun/{$previousSlug}/ için 301 yönlendirme eklendi.";
        }

        return redirect()->route('admin.products.edit', $product)->with('status', $message);
    }

    public function destroy(Product $product): RedirectResponse
    {
        $name = $product->name;

        // Siparis kalemleri urune baglidir; kalici silme yerine arsivlenir.
        $product->delete();

        $this->logger->log('product.deleted', "Ürün arşivlendi: {$name}");

        return redirect()->route('admin.products.index')->with('status', "{$name} arşivlendi.");
    }

    /**
     * Ürün formundan galeri görselini anında çıkarır (medya kütüphanesi korunur).
     */
    public function destroyGalleryMedia(Product $product, Media $media): RedirectResponse
    {
        abort_unless($product->detachGalleryMedia($media), 404);

        $this->logger->log(
            'product.gallery.detached',
            "Galeri görseli üründen çıkarıldı: {$product->name} (#{$media->id})",
            $product,
            ['media_id' => $media->id],
        );

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('status', 'Galeri görseli üründen çıkarıldı.');
    }

    public function duplicate(Product $product): RedirectResponse
    {
        $copy = $this->writer->duplicate($product);

        $this->logger->log(
            'product.duplicated',
            "Ürün kopyalandı: {$product->name} → {$copy->name}",
            $copy,
            ['source_id' => $product->id],
        );

        return redirect()
            ->route('admin.products.edit', $copy)
            ->with('status', "«{$product->name}» kopyalandı. Taslak olarak düzenleyebilirsiniz.");
    }

    /**
     * @return array<string, int>
     */
    private function statusCounts(): array
    {
        $rows = Product::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->get();

        $counts = [];

        foreach ($rows as $row) {
            $key = $row->status instanceof ProductStatus ? $row->status->value : (string) $row->status;
            $counts[$key] = (int) $row->total;
        }

        $counts['all'] = array_sum($counts);

        return $counts;
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Product $product): array
    {
        return [
            'product' => $product,
            'brands' => Brand::query()->orderBy('name')->get(),
            'categories' => ProductCategory::query()->orderBy('path')->get(),
            'tags' => ProductTag::query()->orderBy('name')->get(),
            'attributes' => Attribute::query()->with('values')->orderBy('position')->orderBy('name')->get(),
            'statuses' => ProductStatus::cases(),
            'stockStatuses' => StockStatus::cases(),
            'types' => ProductType::cases(),
        ];
    }
}
