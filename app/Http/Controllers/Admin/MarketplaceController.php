<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\Marketplace;
use App\Enums\ProductStatus;
use App\Enums\SyncStatus;
use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Models\IntegrationLog;
use App\Models\MarketplaceAccount;
use App\Models\MarketplaceBrandMap;
use App\Models\MarketplaceCategoryAttribute;
use App\Models\MarketplaceCategoryMap;
use App\Models\MarketplaceOrder;
use App\Models\MarketplaceProduct;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Services\Marketplace\MappingBackupService;
use App\Services\Marketplace\MarketplaceClient;
use App\Services\Marketplace\MarketplaceHealth;
use App\Services\Marketplace\MarketplaceLogisticsImporter;
use App\Services\Marketplace\MarketplaceOrderImporter;
use App\Services\Marketplace\MarketplaceSyncService;
use App\Services\Marketplace\ProductReadinessChecker;
use App\Support\Audit\ActivityLogger;
use App\Support\Safety\LiveWriteGuard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MarketplaceController extends Controller
{
    public function __construct(
        private readonly MarketplaceSyncService $sync,
        private readonly MarketplaceOrderImporter $orders,
        private readonly MarketplaceClient $client,
        private readonly ProductReadinessChecker $readiness,
        private readonly MarketplaceLogisticsImporter $logistics,
        private readonly MappingBackupService $mappingBackup,
        private readonly MarketplaceHealth $health,
        private readonly ActivityLogger $logger,
    ) {}

    public function index(): View
    {
        MarketplaceAccount::ensureCatalog();

        $accounts = MarketplaceAccount::query()
            ->withCount('listings')
            ->orderBy('id')
            ->get();

        return view('admin.marketplace.index', [
            'accounts' => $accounts,
            'health' => $this->health->snapshot(),
            'live' => app(LiveWriteGuard::class)->allows(LiveWriteGuard::CHANNEL_MARKETPLACE),
        ]);
    }

    public function queue(Request $request): View
    {
        $rows = MarketplaceProduct::query()
            ->whereIn('status', [SyncStatus::Pending, SyncStatus::Error])
            ->with(['product', 'account'])
            ->when($request->filled('marketplace'), fn (Builder $q) => $q->where('marketplace', $request->string('marketplace')))
            ->when($request->filled('status'), fn (Builder $q) => $q->where('status', $request->string('status')))
            ->latest('updated_at')
            ->latest('id')
            ->paginate(40)
            ->withQueryString();

        return view('admin.marketplace.queue', [
            'rows' => $rows,
            'health' => $this->health->snapshot(),
            'marketplaces' => Marketplace::withProductApi(),
            'statuses' => [SyncStatus::Pending, SyncStatus::Error],
            'live' => app(LiveWriteGuard::class)->allows(LiveWriteGuard::CHANNEL_MARKETPLACE),
        ]);
    }

    public function resolveQueue(Request $request): RedirectResponse
    {
        $limit = min(100, max(1, $request->integer('limit', 50)));
        $count = $this->sync->resolvePending($limit);

        $this->logger->log('marketplace.queue.resolve', "Pazaryeri kuyruk çözümleme: {$count} kayıt");

        return back()->with(
            'status',
            $count > 0
                ? "{$count} kuyruk kaydı çözümlendi (canlı kapalıysa dry-run / yerel güncelleme)."
                : 'Çözümlenecek kuyruk kaydı bulunamadı.',
        );
    }

    public function edit(MarketplaceAccount $account): View
    {
        return view('admin.marketplace.edit', [
            'account' => $account,
            'live' => app(LiveWriteGuard::class)->allows(LiveWriteGuard::CHANNEL_MARKETPLACE),
        ]);
    }

    public function update(Request $request, MarketplaceAccount $account): RedirectResponse
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:120'],
            'is_active' => ['boolean'],
            'price_markup' => ['required', 'numeric', 'min:0'],
            'price_markup_type' => ['required', Rule::in(['percent', 'fixed'])],
            'include_tax' => ['boolean'],
            'vat_rate' => ['required', 'integer', 'min:0', 'max:20'],
            'sync_price_stock' => ['boolean'],
            'sync_orders' => ['boolean'],
            'credentials' => ['nullable', 'array'],
        ]);

        $account->fill([
            'label' => $data['label'],
            'is_active' => $request->boolean('is_active'),
            'price_markup' => $data['price_markup'],
            'price_markup_type' => $data['price_markup_type'],
            'include_tax' => $request->boolean('include_tax'),
            'vat_rate' => $data['vat_rate'],
            'sync_price_stock' => $request->boolean('sync_price_stock'),
            'sync_orders' => $request->boolean('sync_orders'),
            'credentials' => $account->mergeCredentials($request->input('credentials', [])),
        ])->save();

        $this->logger->log('marketplace.account.updated', "Pazaryeri hesabı güncellendi: {$account->label}", $account);

        return redirect()->route('admin.marketplace.index')->with('status', 'Hesap kaydedildi. Kimlik bilgileri şifreli saklanır.');
    }

    public function syncPriceStock(MarketplaceAccount $account): RedirectResponse
    {
        $count = $this->sync->syncPriceStock($account);
        $this->logger->log('marketplace.price_stock', "{$account->label} fiyat/stok: {$count} kayıt", $account);

        return back()->with('status', "{$count} ürün için fiyat/stok gönderimi denendi (canlı kapalıysa dry-run).");
    }

    public function fetchOrders(MarketplaceAccount $account): RedirectResponse
    {
        $count = $this->orders->fetch($account);
        $this->logger->log('marketplace.orders.fetch', "{$account->label} sipariş çekimi: {$count}", $account);

        return back()->with('status', "{$count} sipariş kaydı işlendi (canlı kapalıysa uzak API çağrılmaz).");
    }

    public function products(Request $request): View
    {
        MarketplaceAccount::ensureCatalog();

        $rows = MarketplaceProduct::query()
            ->with(['product', 'account'])
            ->when($request->filled('marketplace'), fn (Builder $q) => $q->where('marketplace', $request->string('marketplace')))
            ->when($request->filled('status'), fn (Builder $q) => $q->where('status', $request->string('status')))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.marketplace.products', [
            'rows' => $rows,
            'products' => Product::query()->orderBy('name')->get(['id', 'name', 'sku']),
            'marketplaces' => Marketplace::cases(),
            'statuses' => SyncStatus::cases(),
            'live' => app(LiveWriteGuard::class)->allows(LiveWriteGuard::CHANNEL_MARKETPLACE),
        ]);
    }

    public function mapProduct(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_id' => ['required', 'exists:products,id'],
            'marketplace' => ['required', Rule::enum(Marketplace::class)],
        ]);

        $product = Product::query()->findOrFail($data['product_id']);
        $marketplace = Marketplace::from($data['marketplace']);
        $row = $this->sync->mapProduct($product, $marketplace);

        $this->logger->log('marketplace.product.mapped', "{$product->sku} → {$marketplace->label()}", $row);

        return back()->with('status', 'Ürün eşlemesi kaydedildi.');
    }

    public function pushProduct(MarketplaceProduct $row): RedirectResponse
    {
        $this->sync->push($row->load(['product', 'account']));
        $this->logger->log('marketplace.product.push', "Pazaryeri gönderimi: {$row->marketplace->label()}", $row);

        return back()->with('status', 'Gönderim denendi (canlı kapalıysa dry-run; asenkron kanallarda sonuç beklenir).');
    }

    public function retryProduct(MarketplaceProduct $row): RedirectResponse
    {
        $row->fill([
            'retry_count' => 0,
            'next_retry_at' => null,
            'error_message' => null,
            'status' => SyncStatus::None,
        ])->save();

        $this->sync->push($row->load(['product', 'account']));
        $this->logger->log('marketplace.product.retry', "Tekrar gönderim: {$row->marketplace->label()}", $row);

        return back()->with('status', 'Tekrar gönderim denendi.');
    }

    public function bulkRetry(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer', 'exists:marketplace_products,id'],
        ]);

        $count = 0;

        foreach (MarketplaceProduct::query()->whereIn('id', $data['ids'])->get() as $row) {
            $row->fill([
                'retry_count' => 0,
                'next_retry_at' => null,
                'error_message' => null,
                'status' => SyncStatus::None,
            ])->save();
            $this->sync->push($row->load(['product', 'account']));
            $count++;
        }

        $this->logger->log('marketplace.product.bulk_retry', "Toplu tekrar: {$count}");

        return back()->with('status', "{$count} kayıt için tekrar gönderim denendi.");
    }

    public function readiness(Request $request): View
    {
        $filter = $request->query('filter', 'all');

        $query = Product::query()
            ->with(['brand:id,name', 'categories:id,name', 'media'])
            ->where('status', ProductStatus::Published);

        if ($request->filled('q')) {
            $q = '%'.$request->string('q').'%';
            $query->where(function (Builder $builder) use ($q): void {
                $builder->where('name', 'like', $q)
                    ->orWhere('sku', 'like', $q)
                    ->orWhere('barcode', 'like', $q);
            });
        }

        match ($filter) {
            'missing_barcode' => $query->where(fn (Builder $q) => $q->whereNull('barcode')->orWhere('barcode', '')),
            'missing_brand' => $query->whereNull('brand_id'),
            'missing_category' => $query->whereDoesntHave('categories'),
            default => null,
        };

        $products = $query->latest('id')->paginate(30)->withQueryString();

        $rows = $products->getCollection()->map(function (Product $product) {
            $evaluation = $this->readiness->evaluate($product);

            return [
                'product' => $product,
                'score' => $evaluation['score'],
                'ready' => $evaluation['ready'],
                'missing' => $this->readiness->missingLabels($product),
            ];
        });

        $summary = $this->readiness->summarize(
            Product::query()->where('status', ProductStatus::Published)->limit(200)->get()
        );

        return view('admin.marketplace.readiness', [
            'products' => $products,
            'rows' => $rows,
            'filter' => $filter,
            'summary' => $summary,
            'live' => app(LiveWriteGuard::class)->allows(LiveWriteGuard::CHANNEL_MARKETPLACE),
        ]);
    }

    public function logs(Request $request): View
    {
        $channels = array_map(fn (Marketplace $m) => $m->value, Marketplace::cases());

        $logs = IntegrationLog::query()
            ->whereIn('channel', $channels)
            ->when($request->filled('channel'), fn (Builder $q) => $q->where('channel', $request->string('channel')))
            ->when($request->filled('level'), fn (Builder $q) => $q->where('level', $request->string('level')))
            ->latest('id')
            ->paginate(40)
            ->withQueryString();

        return view('admin.marketplace.logs', [
            'logs' => $logs,
            'marketplaces' => Marketplace::cases(),
            'live' => app(LiveWriteGuard::class)->allows(LiveWriteGuard::CHANNEL_MARKETPLACE),
        ]);
    }

    public function logisticsForm(): View
    {
        return view('admin.marketplace.logistics', [
            'live' => app(LiveWriteGuard::class)->allows(LiveWriteGuard::CHANNEL_MARKETPLACE),
        ]);
    }

    public function logisticsImport(Request $request): RedirectResponse
    {
        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:10240'],
        ]);

        try {
            $result = $this->logistics->importFromCsv($request->file('csv_file'));
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['csv_file' => $e->getMessage()]);
        }

        $this->logger->log('marketplace.logistics.import', "Lojistik import: {$result['updated']} güncellendi");

        $message = "{$result['updated']} ürün güncellendi, {$result['skipped']} satır atlandı.";

        if ($result['missing'] !== []) {
            $message .= ' Bulunamayan SKU: '.implode(', ', array_slice($result['missing'], 0, 10));
        }

        return back()->with('status', $message);
    }

    public function exportMappings(Request $request): StreamedResponse
    {
        $marketplace = $request->query('marketplace');
        $payload = $this->mappingBackup->export(is_string($marketplace) && $marketplace !== '' ? $marketplace : null);
        $filename = 'pazaryeri-eslemeler-'.now()->format('Y-m-d-His').'.json';

        return Response::streamDownload(
            function () use ($payload): void {
                echo json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            },
            $filename,
            ['Content-Type' => 'application/json; charset=UTF-8'],
        );
    }

    public function importMappings(Request $request): RedirectResponse
    {
        $request->validate([
            'json_file' => ['required', 'file', 'mimes:json,txt', 'max:20480'],
        ]);

        try {
            $counts = $this->mappingBackup->importFromJson($request->file('json_file'));
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['json_file' => $e->getMessage()]);
        }

        $this->logger->log('marketplace.mappings.import', 'Eşleme import tamamlandı');

        return back()->with('status', sprintf(
            'Import tamamlandı: %d kategori, %d marka, %d özellik.',
            $counts['category'],
            $counts['brand'],
            $counts['attribute'],
        ));
    }

    public function attributes(Request $request): View
    {
        $attributes = MarketplaceCategoryAttribute::query()
            ->when($request->filled('marketplace'), fn (Builder $q) => $q->where('marketplace', $request->string('marketplace')))
            ->when($request->filled('remote_category_id'), fn (Builder $q) => $q->where('remote_category_id', $request->string('remote_category_id')))
            ->latest('id')
            ->paginate(40)
            ->withQueryString();

        return view('admin.marketplace.attributes', [
            'attributes' => $attributes,
            'marketplaces' => Marketplace::cases(),
            'live' => app(LiveWriteGuard::class)->allows(LiveWriteGuard::CHANNEL_MARKETPLACE),
        ]);
    }

    public function storeAttribute(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'marketplace' => ['required', Rule::enum(Marketplace::class)],
            'remote_category_id' => ['required', 'string', 'max:100'],
            'attribute_remote_id' => ['required', 'string', 'max:100'],
            'attribute_name' => ['required', 'string', 'max:190'],
            'value_remote_id' => ['nullable', 'string', 'max:100'],
            'value_text' => ['nullable', 'string', 'max:500'],
            'is_required' => ['boolean'],
            'allows_custom_value' => ['boolean'],
        ]);

        MarketplaceCategoryAttribute::query()->updateOrCreate(
            [
                'marketplace' => $data['marketplace'],
                'remote_category_id' => $data['remote_category_id'],
                'attribute_remote_id' => $data['attribute_remote_id'],
            ],
            [
                'attribute_name' => $data['attribute_name'],
                'value_remote_id' => $data['value_remote_id'] ?? null,
                'value_text' => $data['value_text'] ?? null,
                'is_required' => $request->boolean('is_required'),
                'allows_custom_value' => $request->boolean('allows_custom_value'),
            ],
        );

        $this->logger->log('marketplace.attribute.saved', 'Özellik eşlemesi kaydedildi');

        return back()->with('status', 'Özellik eşlemesi kaydedildi.');
    }

    public function destroyAttribute(MarketplaceCategoryAttribute $attribute): RedirectResponse
    {
        $attribute->delete();

        return back()->with('status', 'Özellik eşlemesi silindi.');
    }

    public function testConnection(MarketplaceAccount $account): RedirectResponse
    {
        $result = $this->client->testConnection($account);

        IntegrationLog::query()->create([
            'channel' => $account->marketplace->value,
            'level' => $result->ok ? 'info' : 'error',
            'action' => 'connection.test',
            'message' => $result->ok
                ? ($account->label.' bağlantı testi başarılı'.($result->wasDryRun ? ' (dry-run)' : ''))
                : ($account->label.': '.($result->error ?: 'Bağlantı testi başarısız')),
            'context' => ['account_id' => $account->id, 'reference' => $result->reference],
            'subject_type' => $account->getMorphClass(),
            'subject_id' => $account->id,
            'was_dry_run' => $result->wasDryRun,
        ]);

        $this->logger->log(
            'marketplace.connection.test',
            $result->ok ? 'Bağlantı OK' : 'Bağlantı hata',
            $account,
        );

        return back()->with(
            $result->ok ? 'status' : 'error',
            $result->ok
                ? 'Bağlantı testi başarılı'.($result->wasDryRun ? ' (dry-run).' : '.')
                : ($result->error ?: 'Bağlantı testi başarısız.'),
        );
    }

    public function orders(Request $request): View
    {
        $orders = MarketplaceOrder::query()
            ->with('order')
            ->when($request->filled('marketplace'), fn (Builder $q) => $q->where('marketplace', $request->string('marketplace')))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.marketplace.orders', [
            'orders' => $orders,
            'marketplaces' => Marketplace::cases(),
            'live' => app(LiveWriteGuard::class)->allows(LiveWriteGuard::CHANNEL_MARKETPLACE),
        ]);
    }

    public function mappings(): View
    {
        MarketplaceAccount::ensureCatalog();

        return view('admin.marketplace.mappings', [
            'categoryMaps' => MarketplaceCategoryMap::query()->with('category')->latest('id')->get(),
            'brandMaps' => MarketplaceBrandMap::query()->with('brand')->latest('id')->get(),
            'categories' => ProductCategory::query()->orderBy('name')->get(['id', 'name']),
            'brands' => Brand::query()->orderBy('name')->get(['id', 'name']),
            'marketplaces' => Marketplace::cases(),
            'live' => app(LiveWriteGuard::class)->allows(LiveWriteGuard::CHANNEL_MARKETPLACE),
        ]);
    }

    public function storeCategoryMap(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'product_category_id' => ['required', 'exists:product_categories,id'],
            'marketplace' => ['required', Rule::enum(Marketplace::class)],
            'remote_id' => ['required', 'string', 'max:100'],
            'remote_name' => ['required', 'string', 'max:190'],
        ]);

        MarketplaceCategoryMap::query()->updateOrCreate(
            [
                'product_category_id' => $data['product_category_id'],
                'marketplace' => $data['marketplace'],
            ],
            [
                'remote_id' => $data['remote_id'],
                'remote_name' => $data['remote_name'],
            ],
        );

        $this->logger->log('marketplace.map.category', 'Kategori eşlemesi kaydedildi');

        return back()->with('status', 'Kategori eşlemesi kaydedildi.');
    }

    public function destroyCategoryMap(MarketplaceCategoryMap $map): RedirectResponse
    {
        $map->delete();

        return back()->with('status', 'Kategori eşlemesi silindi.');
    }

    public function storeBrandMap(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'brand_id' => ['required', 'exists:brands,id'],
            'marketplace' => ['required', Rule::enum(Marketplace::class)],
            'remote_id' => ['required', 'string', 'max:100'],
            'remote_name' => ['required', 'string', 'max:190'],
        ]);

        MarketplaceBrandMap::query()->updateOrCreate(
            [
                'brand_id' => $data['brand_id'],
                'marketplace' => $data['marketplace'],
            ],
            [
                'remote_id' => $data['remote_id'],
                'remote_name' => $data['remote_name'],
            ],
        );

        $this->logger->log('marketplace.map.brand', 'Marka eşlemesi kaydedildi');

        return back()->with('status', 'Marka eşlemesi kaydedildi.');
    }

    public function destroyBrandMap(MarketplaceBrandMap $map): RedirectResponse
    {
        $map->delete();

        return back()->with('status', 'Marka eşlemesi silindi.');
    }
}
