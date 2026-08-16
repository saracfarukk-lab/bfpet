<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\StockReservation;
use App\Services\Stock\StockService;
use App\Support\Admin\CsvExporter;
use App\Support\Audit\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class InventoryController extends Controller
{
    public function __construct(
        private readonly StockService $stock,
        private readonly ActivityLogger $logger,
    ) {}

    public function index(Request $request): View
    {
        $products = $this->filteredStockProducts($request)
            ->with('media')
            ->orderBy('name')
            ->paginate(40)
            ->withQueryString();

        $reservations = StockReservation::query()
            ->active()
            ->selectRaw('product_id, sum(quantity) as qty')
            ->groupBy('product_id')
            ->pluck('qty', 'product_id');

        return view('admin.inventory.index', [
            'products' => $products,
            'reservations' => $reservations,
            'movements' => StockMovement::query()
                ->with('product')
                ->latest('id')
                ->limit(20)
                ->get(),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $reservations = StockReservation::query()
            ->active()
            ->selectRaw('product_id, sum(quantity) as qty')
            ->groupBy('product_id')
            ->pluck('qty', 'product_id');

        $query = $this->filteredStockProducts($request)->orderBy('name');

        return CsvExporter::download(
            'stok-'.now()->format('Ymd-His').'.csv',
            ['id', 'sku', 'name', 'stock_quantity', 'reserved', 'available', 'low_stock_threshold', 'stock_status'],
            function (callable $write) use ($query, $reservations): void {
                $query->chunk(200, function ($products) use ($write, $reservations): void {
                    foreach ($products as $product) {
                        $reserved = (int) ($reservations[$product->id] ?? 0);
                        $write([
                            $product->id,
                            $product->sku,
                            $product->name,
                            $product->stock_quantity,
                            $reserved,
                            (int) $product->stock_quantity - $reserved,
                            $product->low_stock_threshold,
                            $product->stock_status?->value ?? $product->stock_status,
                        ]);
                    }
                });
            },
        );
    }

    /**
     * @return Builder<Product>
     */
    private function filteredStockProducts(Request $request): Builder
    {
        return Product::query()
            ->where('manage_stock', true)
            ->when($request->string('q')->value(), function (Builder $query, string $term): void {
                $query->where(function (Builder $q) use ($term): void {
                    $q->where('name', 'like', "%{$term}%")
                        ->orWhere('sku', 'like', "%{$term}%");
                });
            })
            ->when($request->boolean('low_stock'), fn (Builder $q) => $q
                ->whereNotNull('low_stock_threshold')
                ->whereColumn('stock_quantity', '<=', 'low_stock_threshold'));
    }

    public function adjust(Request $request, Product $product): RedirectResponse
    {
        $data = $request->validate([
            'quantity_change' => ['required', 'integer', 'min:-99999', 'max:99999', 'not_in:0'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);

        $beforeQty = (int) $product->stock_quantity;

        $this->stock->adjust(
            productId: $product->id,
            variationId: null,
            change: (int) $data['quantity_change'],
            reason: StockMovement::REASON_MANUAL,
            userId: $request->user()?->id,
            note: $data['note'] ?? 'Panel stok düzeltmesi',
        );

        $product->refresh();

        $this->logger->log(
            'inventory.adjust',
            "Stok düzeltildi: {$product->name} ({$data['quantity_change']})",
            $product,
            [
                'source' => 'inventory',
                'changes' => [
                    'stock_quantity' => [
                        'label' => 'Stok',
                        'from' => (string) $beforeQty,
                        'to' => (string) $product->stock_quantity,
                    ],
                ],
            ],
        );

        return back()->with('status', 'Stok güncellendi.');
    }
}
