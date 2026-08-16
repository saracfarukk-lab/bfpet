<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\ReturnStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Services\Orders\ReturnManager;
use App\Support\Audit\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use InvalidArgumentException;

class OrderReturnController extends Controller
{
    public function __construct(
        private readonly ReturnManager $returns,
        private readonly ActivityLogger $logger,
    ) {}

    public function index(Request $request): View
    {
        $returns = OrderReturn::query()
            ->with(['order.customer', 'items'])
            ->when($request->string('q')->value(), function (Builder $query, string $term): void {
                $query->where(function (Builder $q) use ($term): void {
                    $q->where('number', 'like', "%{$term}%")
                        ->orWhereHas('order', fn (Builder $o) => $o->where('number', 'like', "%{$term}%"));
                });
            })
            ->when($request->filled('status'), fn (Builder $q) => $q->where('status', $request->string('status')))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.returns.index', [
            'returns' => $returns,
            'statuses' => ReturnStatus::cases(),
        ]);
    }

    public function create(Request $request): View
    {
        $order = null;
        if ($request->filled('order_id')) {
            $order = Order::query()
                ->with('items')
                ->findOrFail((int) $request->integer('order_id'));
        }

        $returnable = [];
        if ($order !== null) {
            foreach ($order->items as $item) {
                $returnable[$item->id] = $this->returns->returnableQuantity($order, $item);
            }
        }

        return view('admin.returns.create', [
            'order' => $order,
            'returnable' => $returnable,
            'reasons' => ReturnManager::REASONS,
            'eligibleStatuses' => [
                OrderStatus::Processing,
                OrderStatus::OnHold,
                OrderStatus::Completed,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'order_id' => ['required', 'integer', 'exists:orders,id'],
            'reason' => ['nullable', 'string', Rule::in(array_keys(ReturnManager::REASONS))],
            'customer_note' => ['nullable', 'string', 'max:2000'],
            'admin_note' => ['nullable', 'string', 'max:2000'],
            'restock' => ['sometimes', 'boolean'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.order_item_id' => ['required', 'integer'],
            'lines.*.quantity' => ['required', 'integer', 'min:0'],
        ]);

        $order = Order::query()->with('items')->findOrFail((int) $data['order_id']);

        $lines = collect($data['lines'])
            ->filter(fn (array $line): bool => (int) ($line['quantity'] ?? 0) > 0)
            ->map(fn (array $line): array => [
                'order_item_id' => (int) $line['order_item_id'],
                'quantity' => (int) $line['quantity'],
            ])
            ->values()
            ->all();

        try {
            $return = $this->returns->create(
                order: $order,
                lines: $lines,
                user: $request->user(),
                reason: $data['reason'] ?? null,
                customerNote: $data['customer_note'] ?? null,
                adminNote: $data['admin_note'] ?? null,
                restock: $request->boolean('restock', true),
            );
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->withErrors(['lines' => $e->getMessage()]);
        }

        $this->logger->log('return.created', "İade açıldı: {$return->number}", $return);

        return redirect()
            ->route('admin.returns.show', $return)
            ->with('status', 'İade talebi oluşturuldu.');
    }

    public function show(OrderReturn $orderReturn): View
    {
        $orderReturn->load(['order.customer', 'items.orderItem', 'creator', 'resolver']);

        return view('admin.returns.show', [
            'return' => $orderReturn,
            'reasons' => ReturnManager::REASONS,
        ]);
    }

    public function approve(Request $request, OrderReturn $orderReturn): RedirectResponse
    {
        return $this->act($request, $orderReturn, 'approve', 'İade onaylandı.');
    }

    public function reject(Request $request, OrderReturn $orderReturn): RedirectResponse
    {
        return $this->act($request, $orderReturn, 'reject', 'İade reddedildi.');
    }

    public function receive(Request $request, OrderReturn $orderReturn): RedirectResponse
    {
        return $this->act($request, $orderReturn, 'markReceived', 'Ürün alındı olarak işaretlendi.');
    }

    public function complete(Request $request, OrderReturn $orderReturn): RedirectResponse
    {
        return $this->act($request, $orderReturn, 'complete', 'İade tamamlandı.');
    }

    public function cancel(Request $request, OrderReturn $orderReturn): RedirectResponse
    {
        return $this->act($request, $orderReturn, 'cancel', 'İade iptal edildi.');
    }

    private function act(Request $request, OrderReturn $orderReturn, string $method, string $flash): RedirectResponse
    {
        $data = $request->validate([
            'admin_note' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            $this->returns->{$method}($orderReturn, $request->user(), $data['admin_note'] ?? null);
        } catch (InvalidArgumentException $e) {
            return back()->withErrors(['status' => $e->getMessage()]);
        }

        $this->logger->log('return.'.$method, "İade güncellendi: {$orderReturn->number}", $orderReturn);

        return back()->with('status', $flash);
    }
}
