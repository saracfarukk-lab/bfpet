<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Support\Audit\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CampaignController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(Request $request): View
    {
        $tab = $request->string('tab')->toString();

        if (! in_array($tab, ['active', 'scheduled', 'expired', 'featured', 'all'], true)) {
            $tab = 'active';
        }

        $products = Product::query()
            ->with('media')
            ->when($request->string('q')->value(), fn (Builder $query, string $term) => $query->search($term))
            ->when($tab === 'active', fn (Builder $query) => $query->onSale())
            ->when($tab === 'scheduled', fn (Builder $query) => $query->scheduledSale())
            ->when($tab === 'expired', fn (Builder $query) => $query->expiredSale())
            ->when($tab === 'featured', fn (Builder $query) => $query->where('is_featured', true))
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.campaigns.index', [
            'products' => $products,
            'tab' => $tab,
            'counts' => [
                'active' => Product::query()->onSale()->count(),
                'scheduled' => Product::query()->scheduledSale()->count(),
                'expired' => Product::query()->expiredSale()->count(),
                'featured' => Product::query()->where('is_featured', true)->count(),
            ],
        ]);
    }

    public function apply(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_ids' => ['required', 'array', 'min:1'],
            'product_ids.*' => ['integer', 'exists:products,id'],
            'percent' => ['required', 'numeric', 'min:1', 'max:90'],
            'sale_starts_at' => ['nullable', 'date'],
            'sale_ends_at' => ['nullable', 'date', Rule::when($request->filled('sale_starts_at'), ['after:sale_starts_at'])],
        ], [
            'product_ids.required' => 'En az bir ürün seçin.',
            'percent.required' => 'İndirim yüzdesi girin.',
            'sale_ends_at.after' => 'Bitiş tarihi başlangıçtan sonra olmalı.',
        ]);

        $updated = 0;
        $skipped = 0;
        $percent = (float) $data['percent'];

        foreach (Product::query()->whereKey($data['product_ids'])->get() as $product) {
            if ($product->regular_price === null || (float) $product->regular_price <= 0) {
                $skipped++;
                continue;
            }

            $sale = round((float) $product->regular_price * (1 - ($percent / 100)), 2);

            if ($sale <= 0 || $sale >= (float) $product->regular_price) {
                $skipped++;
                continue;
            }

            $product->update([
                'sale_price' => $sale,
                'sale_starts_at' => $data['sale_starts_at'] ?? null,
                'sale_ends_at' => $data['sale_ends_at'] ?? null,
            ]);
            $updated++;
        }

        $this->logger->log('campaign.apply', "Toplu indirim uygulandı: %{$percent}, {$updated} ürün");

        $status = "{$updated} ürüne %{$percent} indirim uygulandı.";

        if ($skipped > 0) {
            $status .= " {$skipped} ürün atlandı (fiyat yok veya uygun değil).";
        }

        return back()->with('status', $status);
    }

    public function end(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_ids' => ['required', 'array', 'min:1'],
            'product_ids.*' => ['integer', 'exists:products,id'],
        ], [
            'product_ids.required' => 'En az bir ürün seçin.',
        ]);

        $updated = Product::query()
            ->whereKey($data['product_ids'])
            ->update([
                'sale_price' => null,
                'sale_starts_at' => null,
                'sale_ends_at' => null,
            ]);

        $this->logger->log('campaign.end', "İndirim bitirildi: {$updated} ürün");

        return back()->with('status', "{$updated} üründe indirim kaldırıldı.");
    }

    public function feature(Request $request, Product $product): RedirectResponse
    {
        $product->update(['is_featured' => ! $product->is_featured]);

        $this->logger->log(
            'campaign.feature',
            $product->is_featured ? "Öne çıkarıldı: {$product->name}" : "Öne çıkarma kaldırıldı: {$product->name}",
            $product,
        );

        return back()->with('status', $product->is_featured ? 'Ürün öne çıkarıldı.' : 'Öne çıkarma kaldırıldı.');
    }
}
