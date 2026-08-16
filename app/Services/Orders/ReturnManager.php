<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Enums\ReturnStatus;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderReturn;
use App\Models\OrderReturnItem;
use App\Models\User;
use App\Services\Stock\StockService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ReturnManager
{
    /** @var array<string, string> */
    public const REASONS = [
        'defective' => 'Kusurlu / arızalı',
        'wrong_item' => 'Yanlış ürün',
        'changed_mind' => 'Vazgeçme',
        'damaged_shipping' => 'Kargoda hasar',
        'other' => 'Diğer',
    ];

    public function __construct(
        private readonly StockService $stock,
        private readonly OrderStatusChanger $statuses,
    ) {}

    /**
     * @param  list<array{order_item_id: int, quantity: int}>  $lines
     */
    public function create(
        Order $order,
        array $lines,
        ?User $user = null,
        ?string $reason = null,
        ?string $customerNote = null,
        ?string $adminNote = null,
        bool $restock = true,
    ): OrderReturn {
        $order->loadMissing('items');

        if (! in_array($order->status, [OrderStatus::Processing, OrderStatus::Completed, OrderStatus::OnHold], true)) {
            throw new InvalidArgumentException('Bu sipariş durumunda iade açılamaz.');
        }

        if ($lines === []) {
            throw new InvalidArgumentException('En az bir satır seçilmelidir.');
        }

        return DB::transaction(function () use ($order, $lines, $user, $reason, $customerNote, $adminNote, $restock): OrderReturn {
            $items = [];
            $refundTotal = 0.0;

            foreach ($lines as $line) {
                $orderItemId = (int) ($line['order_item_id'] ?? 0);
                $qty = (int) ($line['quantity'] ?? 0);
                /** @var OrderItem|null $orderItem */
                $orderItem = $order->items->firstWhere('id', $orderItemId);

                if ($orderItem === null || $qty < 1) {
                    throw new InvalidArgumentException('Geçersiz iade satırı.');
                }

                $available = $this->returnableQuantity($order, $orderItem);
                if ($qty > $available) {
                    throw new InvalidArgumentException("«{$orderItem->name}» için iade edilebilir adet aşıldı ({$available}).");
                }

                $unit = round((float) $orderItem->unit_price, 2);
                $refundTotal += round($unit * $qty, 2);
                $items[] = [
                    'order_item_id' => $orderItem->id,
                    'product_id' => $orderItem->product_id,
                    'quantity' => $qty,
                    'unit_refund' => $unit,
                ];
            }

            $return = OrderReturn::query()->create([
                'number' => $this->nextNumber(),
                'order_id' => $order->id,
                'status' => ReturnStatus::Requested,
                'reason' => $reason,
                'customer_note' => $customerNote,
                'admin_note' => $adminNote,
                'refund_amount' => round($refundTotal, 2),
                'restock' => $restock,
                'created_by' => $user?->id,
            ]);

            foreach ($items as $item) {
                $return->items()->create($item);
            }

            return $return->load(['items.orderItem', 'order']);
        });
    }

    public function approve(OrderReturn $return, ?User $user = null, ?string $adminNote = null): OrderReturn
    {
        return $this->transition($return, ReturnStatus::Approved, $user, $adminNote);
    }

    public function reject(OrderReturn $return, ?User $user = null, ?string $adminNote = null): OrderReturn
    {
        return $this->transition($return, ReturnStatus::Rejected, $user, $adminNote, resolve: true);
    }

    public function markReceived(OrderReturn $return, ?User $user = null, ?string $adminNote = null): OrderReturn
    {
        return $this->transition($return, ReturnStatus::Received, $user, $adminNote);
    }

    public function cancel(OrderReturn $return, ?User $user = null, ?string $adminNote = null): OrderReturn
    {
        return $this->transition($return, ReturnStatus::Cancelled, $user, $adminNote, resolve: true);
    }

    public function complete(OrderReturn $return, ?User $user = null, ?string $adminNote = null): OrderReturn
    {
        if (! in_array($return->status, [ReturnStatus::Approved, ReturnStatus::Received], true)) {
            throw new InvalidArgumentException('Yalnızca onaylı veya ürünü alınmış iadeler tamamlanabilir.');
        }

        return DB::transaction(function () use ($return, $user, $adminNote): OrderReturn {
            $return->loadMissing(['items.orderItem', 'order.items']);

            $return->update([
                'status' => ReturnStatus::Refunded,
                'admin_note' => $adminNote ?? $return->admin_note,
                'resolved_by' => $user?->id,
                'resolved_at' => now(),
            ]);

            $order = $return->order;

            if ($return->restock && $order->status->consumesStock()) {
                $lines = [];
                foreach ($return->items as $item) {
                    $orderItem = $item->orderItem;
                    if ($orderItem === null || $orderItem->product_id === null) {
                        continue;
                    }
                    $lines[] = [
                        'product_id' => (int) $orderItem->product_id,
                        'product_variation_id' => $orderItem->product_variation_id,
                        'quantity' => $item->quantity,
                    ];
                }
                $this->stock->restoreLines($order, $lines, 'RMA '.$return->number);
            }

            if ($this->isFullyReturned($order) && in_array($order->status, [
                OrderStatus::Processing, OrderStatus::Completed, OrderStatus::OnHold,
            ], true)) {
                $this->statuses->change(
                    $order,
                    OrderStatus::Refunded,
                    $user,
                    'RMA tamamlandı: '.$return->number,
                    syncStock: false,
                );
            }

            return $return->fresh(['items.orderItem', 'order']) ?? $return;
        });
    }

    public function returnableQuantity(Order $order, OrderItem $item): int
    {
        $claimed = (int) OrderReturnItem::query()
            ->where('order_item_id', $item->id)
            ->whereHas('orderReturn', function ($q) use ($order): void {
                $q->where('order_id', $order->id)
                    ->whereIn('status', [
                        ReturnStatus::Requested->value,
                        ReturnStatus::Approved->value,
                        ReturnStatus::Received->value,
                        ReturnStatus::Refunded->value,
                    ]);
            })
            ->sum('quantity');

        return max(0, $item->quantity - $claimed);
    }

    public function isFullyReturned(Order $order): bool
    {
        $order->loadMissing('items');

        foreach ($order->items as $item) {
            $returned = (int) OrderReturnItem::query()
                ->where('order_item_id', $item->id)
                ->whereHas('orderReturn', function ($q) use ($order): void {
                    $q->where('order_id', $order->id)
                        ->whereIn('status', [
                            ReturnStatus::Approved->value,
                            ReturnStatus::Received->value,
                            ReturnStatus::Refunded->value,
                        ]);
                })
                ->sum('quantity');

            if ($returned < $item->quantity) {
                return false;
            }
        }

        return $order->items->isNotEmpty();
    }

    private function transition(
        OrderReturn $return,
        ReturnStatus $to,
        ?User $user = null,
        ?string $adminNote = null,
        bool $resolve = false,
    ): OrderReturn {
        if (! $this->allowed($return->status, $to)) {
            throw new InvalidArgumentException("{$return->status->label()} → {$to->label()} geçişi yapılamaz.");
        }

        $payload = [
            'status' => $to,
            'admin_note' => $adminNote ?? $return->admin_note,
        ];

        if ($resolve) {
            $payload['resolved_by'] = $user?->id;
            $payload['resolved_at'] = now();
        }

        $return->update($payload);

        return $return->fresh(['items.orderItem', 'order']) ?? $return;
    }

    private function allowed(ReturnStatus $from, ReturnStatus $to): bool
    {
        $map = [
            ReturnStatus::Requested->value => [
                ReturnStatus::Approved, ReturnStatus::Rejected, ReturnStatus::Cancelled,
            ],
            ReturnStatus::Approved->value => [
                ReturnStatus::Received, ReturnStatus::Refunded, ReturnStatus::Cancelled,
            ],
            ReturnStatus::Received->value => [
                ReturnStatus::Refunded,
            ],
        ];

        return in_array($to, $map[$from->value] ?? [], true);
    }

    private function nextNumber(): string
    {
        do {
            $number = 'RMA'.now()->format('ymd').random_int(1000, 9999);
        } while (OrderReturn::query()->where('number', $number)->exists());

        return $number;
    }
}
