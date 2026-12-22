<?php

declare(strict_types=1);

namespace App\Services\Reports;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\OrderItem;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Satış / kanal özeti — tarih aralığı + created_via breakdown.
 * Chart package yok; panel CSS bar satırları için düz veri üretir.
 */
final class SalesReportBuilder
{
    /** @var list<OrderStatus> */
    public const REVENUE_STATUSES = [
        OrderStatus::Processing,
        OrderStatus::OnHold,
        OrderStatus::Completed,
    ];

    /**
     * @return array{
     *     from: Carbon,
     *     to: Carbon,
     *     channel: string|null,
     *     totals: array{orders: int, revenue_orders: int, revenue: float, aov: float, paid: int},
     *     channels: list<array{via: string, label: string, orders: int, revenue: float, share: float}>,
     *     statuses: list<array{status: OrderStatus, label: string, orders: int, revenue: float}>,
     *     payments: list<array{method: string, label: string, orders: int, revenue: float}>,
     *     daily: list<array{date: string, label: string, orders: int, revenue: float, pct: float}>,
     *     top_products: list<array{name: string, qty: int, revenue: float}>,
     * }
     */
    public function build(Carbon $from, Carbon $to, ?string $channel = null): array
    {
        $from = $from->copy()->startOfDay();
        $to = $to->copy()->endOfDay();
        $channel = filled($channel) ? $channel : null;

        $base = $this->baseQuery($from, $to, $channel);
        $revenueBase = (clone $base)->whereIn('status', self::REVENUE_STATUSES);

        $orders = (clone $base)->count();
        $revenueOrders = (clone $revenueBase)->count();
        $revenue = (float) (clone $revenueBase)->sum('grand_total');
        $aov = $revenueOrders > 0 ? round($revenue / $revenueOrders, 2) : 0.0;
        $paid = (clone $base)->whereNotNull('paid_at')->count();

        $channels = $this->channelBreakdown($from, $to, $revenue);
        $statuses = $this->statusBreakdown($from, $to, $channel);
        $payments = $this->paymentBreakdown($from, $to, $channel);
        $daily = $this->dailySeries($from, $to, $channel);
        $topProducts = $this->topProducts($from, $to, $channel);

        return [
            'from' => $from,
            'to' => $to,
            'channel' => $channel,
            'totals' => [
                'orders' => $orders,
                'revenue_orders' => $revenueOrders,
                'revenue' => round($revenue, 2),
                'aov' => $aov,
                'paid' => $paid,
            ],
            'channels' => $channels,
            'statuses' => $statuses,
            'payments' => $payments,
            'daily' => $daily,
            'top_products' => $topProducts,
        ];
    }

    /**
     * @return array<string, string>
     */
    public static function channelOptions(): array
    {
        return [
            'checkout' => 'Mağaza',
            'admin' => 'Panel',
            'field' => 'Saha',
            'marketplace' => 'Pazaryeri',
            'import' => 'Import',
        ];
    }

    public static function channelLabel(?string $via): string
    {
        $via = (string) $via;

        return self::channelOptions()[$via] ?? ($via !== '' ? $via : 'Mağaza');
    }

    /**
     * @return Builder<Order>
     */
    private function baseQuery(Carbon $from, Carbon $to, ?string $channel): Builder
    {
        return Order::query()
            ->whereBetween('placed_at', [$from, $to])
            ->when($channel !== null, fn (Builder $q) => $q->where('created_via', $channel));
    }

    /**
     * @return list<array{via: string, label: string, orders: int, revenue: float, share: float}>
     */
    private function channelBreakdown(Carbon $from, Carbon $to, float $totalRevenue): array
    {
        $rows = Order::query()
            ->select([
                'created_via',
                DB::raw('COUNT(*) as orders_count'),
                DB::raw('SUM(CASE WHEN status IN (\'processing\',\'on_hold\',\'completed\') THEN grand_total ELSE 0 END) as revenue_sum'),
            ])
            ->whereBetween('placed_at', [$from, $to])
            ->groupBy('created_via')
            ->orderByDesc('revenue_sum')
            ->get();

        return $rows->map(function ($row) use ($totalRevenue): array {
            $via = (string) ($row->created_via ?: 'checkout');
            $revenue = round((float) $row->revenue_sum, 2);

            return [
                'via' => $via,
                'label' => self::channelLabel($via),
                'orders' => (int) $row->orders_count,
                'revenue' => $revenue,
                'share' => $totalRevenue > 0 ? round(($revenue / $totalRevenue) * 100, 1) : 0.0,
            ];
        })->values()->all();
    }

    /**
     * @return list<array{status: OrderStatus, label: string, orders: int, revenue: float}>
     */
    private function statusBreakdown(Carbon $from, Carbon $to, ?string $channel): array
    {
        $rows = $this->baseQuery($from, $to, $channel)
            ->select([
                'status',
                DB::raw('COUNT(*) as orders_count'),
                DB::raw('SUM(grand_total) as revenue_sum'),
            ])
            ->groupBy('status')
            ->get();

        return $rows
            ->map(function ($row): ?array {
                $status = $row->status instanceof OrderStatus
                    ? $row->status
                    : OrderStatus::tryFrom((string) $row->status);

                if (! $status instanceof OrderStatus) {
                    return null;
                }

                return [
                    'status' => $status,
                    'label' => $status->label(),
                    'orders' => (int) $row->orders_count,
                    'revenue' => round((float) $row->revenue_sum, 2),
                ];
            })
            ->filter()
            ->sortByDesc('orders')
            ->values()
            ->all();
    }

    /**
     * @return list<array{method: string, label: string, orders: int, revenue: float}>
     */
    private function paymentBreakdown(Carbon $from, Carbon $to, ?string $channel): array
    {
        $rows = $this->baseQuery($from, $to, $channel)
            ->whereIn('status', self::REVENUE_STATUSES)
            ->select([
                'payment_method',
                DB::raw('COUNT(*) as orders_count'),
                DB::raw('SUM(grand_total) as revenue_sum'),
            ])
            ->groupBy('payment_method')
            ->orderByDesc('revenue_sum')
            ->get();

        return $rows->map(function ($row): array {
            $method = (string) ($row->payment_method ?: '—');

            return [
                'method' => $method,
                'label' => match ($method) {
                    'paytr' => 'PayTR',
                    'nkolay' => 'N Kolay',
                    'cod' => 'Kapıda ödeme',
                    '—' => 'Belirtilmemiş',
                    default => $method,
                },
                'orders' => (int) $row->orders_count,
                'revenue' => round((float) $row->revenue_sum, 2),
            ];
        })->values()->all();
    }

    /**
     * @return list<array{date: string, label: string, orders: int, revenue: float, pct: float}>
     */
    private function dailySeries(Carbon $from, Carbon $to, ?string $channel): array
    {
        $driver = DB::connection()->getDriverName();
        $dayExpr = match ($driver) {
            'sqlite' => "strftime('%Y-%m-%d', placed_at)",
            default => 'DATE(placed_at)',
        };

        /** @var Collection<int, object> $rows */
        $rows = $this->baseQuery($from, $to, $channel)
            ->whereIn('status', self::REVENUE_STATUSES)
            ->select([
                DB::raw("{$dayExpr} as day"),
                DB::raw('COUNT(*) as orders_count'),
                DB::raw('SUM(grand_total) as revenue_sum'),
            ])
            ->groupBy('day')
            ->orderBy('day')
            ->get()
            ->keyBy('day');

        $maxRevenue = (float) $rows->max('revenue_sum');
        $cursor = $from->copy()->startOfDay();
        $end = $to->copy()->startOfDay();
        $series = [];

        while ($cursor->lte($end)) {
            $key = $cursor->toDateString();
            $row = $rows->get($key);
            $revenue = round((float) ($row->revenue_sum ?? 0), 2);

            $series[] = [
                'date' => $key,
                'label' => $cursor->format('d.m'),
                'orders' => (int) ($row->orders_count ?? 0),
                'revenue' => $revenue,
                'pct' => $maxRevenue > 0 ? round(($revenue / $maxRevenue) * 100, 1) : 0.0,
            ];

            $cursor->addDay();
        }

        return $series;
    }

    /**
     * @return list<array{name: string, qty: int, revenue: float}>
     */
    private function topProducts(Carbon $from, Carbon $to, ?string $channel): array
    {
        $orderIds = $this->baseQuery($from, $to, $channel)
            ->whereIn('status', self::REVENUE_STATUSES)
            ->pluck('id');

        if ($orderIds->isEmpty()) {
            return [];
        }

        return OrderItem::query()
            ->select([
                'name',
                DB::raw('SUM(quantity) as sold_qty'),
                DB::raw('SUM(total) as revenue_sum'),
            ])
            ->whereIn('order_id', $orderIds)
            ->groupBy('name')
            ->orderByDesc('sold_qty')
            ->limit(10)
            ->get()
            ->map(fn ($row): array => [
                'name' => (string) $row->name,
                'qty' => (int) $row->sold_qty,
                'revenue' => round((float) $row->revenue_sum, 2),
            ])
            ->all();
    }
}
