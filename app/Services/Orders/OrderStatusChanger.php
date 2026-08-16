<?php

declare(strict_types=1);

namespace App\Services\Orders;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\User;
use App\Services\CommonPanel\CommonPanelDispatcher;
use App\Services\Notifications\OrderMailService;
use App\Services\Notifications\OrderNotifier;
use App\Services\Stock\StockService;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class OrderStatusChanger
{
    public function __construct(
        private readonly StockService $stock,
        private readonly OrderNotifier $notifier,
        private readonly OrderMailService $orderMail,
        private readonly CommonPanelDispatcher $commonPanel,
    ) {}

    public function change(
        Order $order,
        OrderStatus $to,
        ?User $user = null,
        ?string $note = null,
        bool $syncStock = true,
    ): Order {
        $from = $order->status;

        if ($from === $to) {
            return $order;
        }

        if (! $this->allowed($from, $to)) {
            throw new InvalidArgumentException("{$from->label()} durumundan {$to->label()} durumuna geçilemez.");
        }

        return DB::transaction(function () use ($order, $from, $to, $user, $note, $syncStock): Order {
            $order->loadMissing('items');
            $order->update(['status' => $to]);

            OrderStatusHistory::query()->create([
                'order_id' => $order->id,
                'from_status' => $from,
                'to_status' => $to,
                'user_id' => $user?->id,
                'note' => $note,
            ]);

            if ($syncStock) {
                $this->syncStock($order, $from, $to);
            }

            $fresh = $order->fresh(['items', 'statusHistory', 'customer']) ?? $order;

            $this->notifier->notifyIfDue($fresh);
            $this->orderMail->sendStatusUpdated($fresh, $from, $to);
            $this->commonPanel->queue($fresh);

            return $fresh;
        });
    }

    private function allowed(OrderStatus $from, OrderStatus $to): bool
    {
        $map = [
            OrderStatus::Pending->value => [
                OrderStatus::Processing, OrderStatus::OnHold, OrderStatus::Cancelled, OrderStatus::Failed,
            ],
            OrderStatus::OnHold->value => [
                OrderStatus::Processing, OrderStatus::Cancelled, OrderStatus::Refunded,
            ],
            OrderStatus::Processing->value => [
                OrderStatus::Completed, OrderStatus::OnHold, OrderStatus::Cancelled, OrderStatus::Refunded,
            ],
            OrderStatus::Completed->value => [
                OrderStatus::Refunded,
            ],
            OrderStatus::Failed->value => [
                OrderStatus::Pending, OrderStatus::Cancelled,
            ],
        ];

        return in_array($to, $map[$from->value] ?? [], true);
    }

    private function syncStock(Order $order, OrderStatus $from, OrderStatus $to): void
    {
        if ($to->consumesStock() && ! $from->consumesStock()) {
            $this->stock->consumeForOrder($order);

            return;
        }

        if ($from->consumesStock() && ! $to->consumesStock()) {
            $this->stock->restoreForOrder($order, $to->label());

            return;
        }

        if (! $to->consumesStock()) {
            $this->stock->releaseForOrder($order);
        }
    }
}
