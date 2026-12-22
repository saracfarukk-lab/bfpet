<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderNote;
use App\Models\Product;
use App\Models\Shipment;
use App\Services\Notifications\OrderMailService;
use App\Services\Notifications\OrderNotifier;
use App\Services\Orders\AdminOrderCreator;
use App\Services\Orders\AdminOrderEditor;
use App\Services\Orders\OrderStatusChanger;
use App\Services\Shipping\OrderShipmentService;
use App\Services\Shipping\TrackingUrl;
use App\Support\Admin\CsvExporter;
use App\Support\Audit\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderStatusChanger $statuses,
        private readonly ActivityLogger $logger,
        private readonly OrderNotifier $notifier,
        private readonly AdminOrderCreator $creator,
        private readonly AdminOrderEditor $editor,
        private readonly OrderMailService $orderMail,
        private readonly OrderShipmentService $shipments,
    ) {}

    public function index(Request $request): View
    {
        $orders = $this->filteredOrders($request)
            ->with('customer')
            ->withCount('shipments')
            ->latest('placed_at')
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'statuses' => OrderStatus::cases(),
            'statusCounts' => $this->statusCounts(),
            'paymentMethods' => PaymentMethod::cases(),
            'channels' => [
                'checkout' => 'Mağaza',
                'admin' => 'Panel',
                'marketplace' => 'Pazaryeri',
                'import' => 'Import',
            ],
            'hasActiveFilters' => $request->filled('q')
                || $request->filled('status')
                || $request->filled('date_from')
                || $request->filled('date_to')
                || $request->filled('payment')
                || $request->filled('payment_method')
                || $request->filled('via')
                || $request->filled('shipment'),
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $query = $this->filteredOrders($request)
            ->with('customer')
            ->withCount('shipments')
            ->latest('placed_at')
            ->latest('id');

        return CsvExporter::download(
            'siparisler-'.now()->format('Ymd-His').'.csv',
            ['number', 'status', 'channel', 'customer', 'email', 'payment_method', 'paid', 'grand_total', 'currency', 'shipments', 'placed_at'],
            function (callable $write) use ($query): void {
                $query->chunk(200, function ($orders) use ($write): void {
                    foreach ($orders as $order) {
                        $write([
                            $order->number,
                            $order->status?->value ?? $order->status,
                            $order->channelLabel(),
                            $order->customerName(),
                            $order->customer?->email,
                            $order->payment_method,
                            $order->isPaid() ? '1' : '0',
                            $order->grand_total,
                            $order->currency,
                            $order->shipments_count ?? 0,
                            optional($order->placed_at)?->format('Y-m-d H:i:s'),
                        ]);
                    }
                });
            },
        );
    }

    /**
     * @return Builder<Order>
     */
    private function filteredOrders(Request $request): Builder
    {
        return Order::query()
            ->when($request->string('q')->value(), function (Builder $query, string $term): void {
                $query->where(function (Builder $q) use ($term): void {
                    $q->where('number', 'like', "%{$term}%")
                        ->orWhere('coupon_code', 'like', "%{$term}%")
                        ->orWhereHas('customer', fn (Builder $c) => $c
                            ->where('email', 'like', "%{$term}%")
                            ->orWhere('first_name', 'like', "%{$term}%")
                            ->orWhere('last_name', 'like', "%{$term}%"));
                });
            })
            ->when($request->filled('status'), fn (Builder $q) => $q->where('status', $request->string('status')))
            ->when($request->filled('date_from'), fn (Builder $q) => $q->whereDate('placed_at', '>=', $request->date('date_from')))
            ->when($request->filled('date_to'), fn (Builder $q) => $q->whereDate('placed_at', '<=', $request->date('date_to')))
            ->when($request->string('payment')->value() === 'paid', fn (Builder $q) => $q->whereNotNull('paid_at'))
            ->when($request->string('payment')->value() === 'unpaid', fn (Builder $q) => $q->whereNull('paid_at'))
            ->when($request->filled('payment_method'), fn (Builder $q) => $q->where('payment_method', $request->string('payment_method')))
            ->when($request->filled('via'), fn (Builder $q) => $q->where('created_via', $request->string('via')))
            ->when($request->string('shipment')->value() === '1', fn (Builder $q) => $q->whereHas('shipments'))
            ->when($request->string('shipment')->value() === '0', fn (Builder $q) => $q->whereDoesntHave('shipments'));
    }

    /**
     * @return array<string, int>
     */
    private function statusCounts(): array
    {
        $rows = Order::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->get();

        $counts = [];

        foreach ($rows as $row) {
            $key = $row->status instanceof OrderStatus ? $row->status->value : (string) $row->status;
            $counts[$key] = (int) $row->total;
        }

        $counts['all'] = array_sum($counts);

        return $counts;
    }

    public function create(): View
    {
        return view('admin.orders.create', [
            'products' => Product::query()
                ->published()
                ->orderBy('name')
                ->get(['id', 'name', 'sku', 'type', 'regular_price', 'sale_price', 'stock_quantity', 'manage_stock']),
            'statuses' => OrderStatus::cases(),
            'paymentMethods' => PaymentMethod::cases(),
            'defaultShipping' => (float) config('kosar.shipping.flat_rate_amount', 0),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address_line_1' => ['required', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:120'],
            'postcode' => ['nullable', 'string', 'max:20'],
            'country' => ['nullable', 'string', 'max:2'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'discount_total' => ['nullable', 'numeric', 'min:0'],
            'shipping_total' => ['nullable', 'numeric', 'min:0'],
            'customer_note' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'items.*.unit_price' => ['nullable', 'numeric', 'min:0'],
        ]);

        try {
            $order = $this->creator->create($data, $data['items'], $request->user()?->id);
        } catch (InvalidArgumentException $exception) {
            return back()->withInput()->withErrors(['order' => $exception->getMessage()]);
        }

        $this->logger->log('order.created', "Panel siparişi oluşturuldu: {$order->number}", $order);

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('status', "Sipariş {$order->number} oluşturuldu.");
    }

    public function edit(Order $order): View
    {
        $order->load(['items.product', 'customer']);
        $billing = $order->billing_address ?? [];

        return view('admin.orders.edit', [
            'order' => $order,
            'billing' => $billing,
            'products' => Product::query()->published()->orderBy('name')->get(['id', 'name', 'sku', 'regular_price', 'sale_price']),
            'statuses' => OrderStatus::cases(),
            'paymentMethods' => PaymentMethod::cases(),
        ]);
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'first_name' => ['required', 'string', 'max:120'],
            'last_name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:190'],
            'phone' => ['nullable', 'string', 'max:40'],
            'address_line_1' => ['required', 'string', 'max:255'],
            'address_line_2' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:120'],
            'postcode' => ['nullable', 'string', 'max:20'],
            'country' => ['nullable', 'string', 'max:2'],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'discount_total' => ['nullable', 'numeric', 'min:0'],
            'shipping_total' => ['nullable', 'numeric', 'min:0'],
            'customer_note' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id' => ['nullable', 'integer'],
            'items.*.product_id' => ['nullable', 'integer', 'exists:products,id'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:999'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'items.*.remove' => ['sometimes', 'boolean'],
        ]);

        try {
            $order = $this->editor->update($order, $data, $data['items']);
        } catch (InvalidArgumentException $exception) {
            return back()->withInput()->withErrors(['order' => $exception->getMessage()]);
        }

        $this->logger->log('order.updated', "Sipariş güncellendi: {$order->number}", $order);

        return redirect()
            ->route('admin.orders.show', $order)
            ->with('status', 'Sipariş güncellendi.');
    }

    public function destroy(Order $order): RedirectResponse
    {
        $number = $order->number;
        $order->delete();
        $this->logger->log('order.deleted', "Sipariş silindi: {$number}");

        return redirect()
            ->route('admin.orders.index')
            ->with('status', "{$number} numaralı sipariş silindi.");
    }

    public function bulkDestroy(Request $request): RedirectResponse
    {
        $request->merge(['bulk_action' => 'delete']);

        return $this->bulk($request);
    }

    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'orders' => ['required', 'array', 'min:1'],
            'orders.*' => ['integer', 'exists:orders,id'],
            'bulk_action' => ['required', Rule::in(['status', 'delete'])],
            'status' => ['required_if:bulk_action,status', 'nullable', Rule::enum(OrderStatus::class)],
        ]);

        $orders = Order::query()->whereIn('id', $data['orders'])->get();

        if ($data['bulk_action'] === 'delete') {
            $count = DB::transaction(function () use ($orders): int {
                foreach ($orders as $order) {
                    $order->delete();
                }

                return $orders->count();
            });

            $this->logger->log('order.bulk_deleted', "{$count} sipariş silindi");

            return redirect()
                ->route('admin.orders.index')
                ->with('status', "{$count} sipariş silindi.");
        }

        $to = OrderStatus::from($data['status']);
        $updated = 0;
        $skipped = 0;

        foreach ($orders as $order) {
            try {
                $this->statuses->change($order, $to, $request->user());
                $updated++;
            } catch (InvalidArgumentException) {
                $skipped++;
            }
        }

        $this->logger->log(
            'order.bulk_status',
            "{$updated} sipariş → {$to->label()}".($skipped > 0 ? " ({$skipped} atlandı)" : ''),
        );

        $message = "{$updated} sipariş durumu «{$to->label()}» olarak güncellendi.";
        if ($skipped > 0) {
            $message .= " {$skipped} sipariş geçiş kuralına uymadığı için atlandı.";
        }

        return redirect()
            ->route('admin.orders.index')
            ->with('status', $message);
    }

    public function paymentReminder(Order $order): RedirectResponse
    {
        $result = $this->orderMail->sendPaymentReminder($order);

        if (! $result['ok']) {
            return back()->withErrors(['order' => $result['error'] ?? 'Hatırlatma gönderilemedi.']);
        }

        $this->logger->log('order.payment_reminder', "Ödeme hatırlatması: {$order->number}", $order);

        $message = $result['dry_run']
            ? 'Ödeme hatırlatması dry-run olarak işlendi (canlı bildirim kapalı).'
            : 'Ödeme hatırlatması gönderildi.';

        return back()->with('status', $message);
    }

    public function markOnAccountPaid(Request $request, Order $order): RedirectResponse
    {
        $method = PaymentMethod::tryFrom((string) $order->payment_method);

        if ($method === null || ! $method->isOffline()) {
            return back()->withErrors(['order' => 'Bu siparişin tahsilatı elle işaretlenemez.']);
        }

        if ($order->isPaid()) {
            return back()->with('status', 'Bu siparişin tahsilatı zaten işaretli.');
        }

        $order->update(['paid_at' => now()]);

        OrderNote::query()->create([
            'order_id' => $order->id,
            'user_id' => $request->user()?->id,
            'body' => $method->isOnAccount() ? 'Cari tahsilat alındı olarak işaretlendi.' : 'Tahsilat alındı olarak işaretlendi.',
            'is_customer_visible' => false,
        ]);

        $this->logger->log('order.on_account_paid', "Cari tahsilat işaretlendi: {$order->number}", $order);

        return back()->with('status', $method->isOnAccount()
            ? 'Cari tahsilat işaretlendi, tutar bayinin limitine geri eklendi.'
            : 'Tahsilat işaretlendi.');
    }

    public function shippingLabel(Order $order): View
    {
        $order->load(['items', 'customer', 'shipments']);

        return view('admin.orders.shipping-label', compact('order'));
    }

    public function show(Order $order): View
    {
        $order->load(['items.product', 'customer', 'statusHistory.user', 'notes.user', 'payments', 'shipments', 'returns']);

        return view('admin.orders.show', compact('order'));
    }

    public function updateStatus(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(OrderStatus::class)],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $this->statuses->change(
                $order,
                OrderStatus::from($data['status']),
                $request->user(),
                $data['note'] ?? null,
            );
        } catch (InvalidArgumentException $exception) {
            return back()->withErrors(['status' => $exception->getMessage()]);
        }

        $this->logger->log('order.status', "Sipariş {$order->number} durumu güncellendi", $order);

        return back()->with('status', 'Sipariş durumu güncellendi.');
    }

    public function storeNote(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'body' => ['required', 'string', 'max:5000'],
            'is_customer_visible' => ['sometimes', 'boolean'],
        ]);

        $order->notes()->create([
            'user_id' => $request->user()?->id,
            'body' => $data['body'],
            'is_customer_visible' => $request->boolean('is_customer_visible'),
        ]);

        $this->logger->log('order.note', "Sipariş {$order->number} notu eklendi", $order);

        return back()->with('status', 'Not eklendi.');
    }

    public function invoice(Order $order): View
    {
        $order->load(['items', 'customer', 'payments', 'shipments']);

        return view('admin.orders.invoice', compact('order'));
    }

    public function invoices(): View
    {
        $orders = Order::query()
            ->where('is_corporate', true)
            ->latest('placed_at')
            ->paginate(30);

        return view('admin.invoices.index', compact('orders'));
    }

    public function storeShipment(Request $request, Order $order): RedirectResponse
    {
        $carriers = array_keys(config('kosar.shipping.carriers'));

        $data = $request->validate([
            'carrier' => ['required', Rule::in($carriers)],
            'tracking_number' => ['required', 'string', 'max:120'],
            'tracking_url' => ['nullable', 'url', 'max:500'],
        ]);

        $order->shipments()->create([
            'carrier' => $data['carrier'],
            'tracking_number' => $data['tracking_number'],
            'tracking_url' => TrackingUrl::for($data['carrier'], $data['tracking_number'], $data['tracking_url'] ?? null),
            'status' => 'shipped',
            'shipped_at' => now(),
        ]);

        $this->logger->log('order.shipment', "Sipariş {$order->number} kargo bilgisi eklendi", $order);

        return back()->with('status', 'Kargo takip bilgisi kaydedildi.');
    }

    public function planShipment(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'carrier' => ['required', 'in:dhl,manual'],
        ]);

        $shipment = $this->shipments->plan($order, $data['carrier']);

        return back()->with('status', "Kargo planı oluşturuldu (#{$shipment->id}, {$data['carrier']}).");
    }

    public function dispatchShipment(Order $order, Shipment $shipment): RedirectResponse
    {
        abort_unless($shipment->order_id === $order->id, 404);

        try {
            $shipment = $this->shipments->dispatch($shipment);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        $dry = (bool) data_get($shipment->meta, 'dry_run');

        return back()->with(
            'status',
            'Gönderi oluşturuldu: '.($shipment->tracking_number ?: '—').($dry ? ' (dry-run)' : ''),
        );
    }

    public function syncShipment(Order $order, Shipment $shipment): RedirectResponse
    {
        abort_unless($shipment->order_id === $order->id, 404);

        try {
            $shipment = $this->shipments->sync($shipment);
        } catch (RuntimeException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('status', "Takip senkronlandı: {$shipment->status}");
    }

    public function downloadShipmentLabel(Order $order, Shipment $shipment): StreamedResponse|RedirectResponse
    {
        abort_unless($shipment->order_id === $order->id, 404);

        if (! filled($shipment->label_path) || ! Storage::disk('local')->exists($shipment->label_path)) {
            return back()->with('error', 'Etiket dosyası yok. Önce gönderiyi oluşturun.');
        }

        return Storage::disk('local')->download(
            $shipment->label_path,
            basename((string) $shipment->label_path),
        );
    }

    public function resendNotification(Order $order): RedirectResponse
    {
        $this->notifier->notifyIfDue($order, force: true);

        $this->logger->log('order.notify', "Sipariş {$order->number} bildirimi tekrar kuyruğa alındı", $order);

        return back()->with('status', 'Bildirim tekrar gönderildi (canlı kapalıysa dry-run kaydı oluşur).');
    }
}
