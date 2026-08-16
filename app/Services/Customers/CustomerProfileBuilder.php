<?php

declare(strict_types=1);

namespace App\Services\Customers;

use App\Enums\OrderStatus;
use App\Models\Cart;
use App\Models\Customer;
use App\Models\Order;
use App\Models\ProductReview;
use App\Services\Reports\SalesReportBuilder;
use Illuminate\Support\Collection;

/**
 * Müşteri 360 özeti — LTV / AOV / son sipariş + ilişkili paneller.
 */
final class CustomerProfileBuilder
{
    /**
     * @return array{
     *     order_count: int,
     *     open_orders: int,
     *     revenue_orders: int,
     *     ltv: float,
     *     aov: float,
     *     last_order_at: ?\Illuminate\Support\Carbon,
     *     first_order_at: ?\Illuminate\Support\Carbon,
     *     paid_count: int,
     *     review_count: int,
     *     abandoned_carts: int,
     *     orders: Collection<int, Order>,
     * }
     */
    public function build(Customer $customer): array
    {
        $base = Order::query()->where('customer_id', $customer->id);
        $revenueBase = (clone $base)->whereIn('status', SalesReportBuilder::REVENUE_STATUSES);

        $orderCount = (clone $base)->count();
        $revenueOrders = (clone $revenueBase)->count();
        $ltv = round((float) (clone $revenueBase)->sum('grand_total'), 2);
        $aov = $revenueOrders > 0 ? round($ltv / $revenueOrders, 2) : 0.0;

        $lastOrderAt = (clone $base)->max('placed_at');
        $firstOrderAt = (clone $base)->min('placed_at');

        $openOrders = (clone $base)->whereIn('status', [
            OrderStatus::Pending,
            OrderStatus::Processing,
            OrderStatus::OnHold,
        ])->count();

        $paidCount = (clone $base)->whereNotNull('paid_at')->count();

        $orders = (clone $base)
            ->latest('placed_at')
            ->limit(25)
            ->get();

        return [
            'order_count' => $orderCount,
            'open_orders' => $openOrders,
            'revenue_orders' => $revenueOrders,
            'ltv' => $ltv,
            'aov' => $aov,
            'last_order_at' => $lastOrderAt ? \Illuminate\Support\Carbon::parse($lastOrderAt) : null,
            'first_order_at' => $firstOrderAt ? \Illuminate\Support\Carbon::parse($firstOrderAt) : null,
            'paid_count' => $paidCount,
            'review_count' => ProductReview::query()->where('customer_id', $customer->id)->count(),
            'abandoned_carts' => Cart::query()
                ->where('customer_id', $customer->id)
                ->whereHas('items')
                ->where('last_activity_at', '<', now()->subHours(2))
                ->count(),
            'orders' => $orders,
        ];
    }
}
