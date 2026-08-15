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
use App\Services\Catalog\ProductWriter;
use App\Support\Audit\ActivityLogger;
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
            ->orderBy('id');

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['id', 'sku', 'name', 'slug', 'status', 'brand', 'regular_price', 'sale_price', 'stock_quantity', 'stock_status']);

            $query->chunk(200, function ($products) use ($out): void {
                foreach ($products as $product) {
                    fputcsv($out, [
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

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function create(): View
    {
        $product = new Product;

        return view('admin.products.create', $this->formData($product));
    }

    public function store(ProductRequest $request): RedirectResponse
    {
        $product = $this->writer->create($request->validated(), $request->user()->id);

        $this->logger->log('product.created', "Ürün oluşturuldu: {$product->name}", $product);

        return redirect()
            ->route('admin.products.edit', $product)
            ->with('status', "{$product->name} oluşturuldu.");
    }

    public function edit(Product $product): View
    {
        $product->load(['categories', 'tags', 'media', 'productAttributes.values', 'seoMeta', 'variations']);

        return view('admin.products.edit', $this->formData($product));
    }

    public function update(ProductRequest $request, Product $product): RedirectResponse
    {
        $previousSlug = $product->slug;

        $this->writer->update($product, $request->validated(), $request->user()->id);

        $this->logger->log(
            'product.updated',
            "Ürün güncellendi: {$product->name}",
            $product,
            $previousSlug !== $product->slug ? ['previous_slug' => $previousSlug, 'new_slug' => $product->slug] : [],
        );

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
