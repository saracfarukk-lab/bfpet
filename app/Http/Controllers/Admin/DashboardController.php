<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\StockStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Support\Admin\ActionInbox;
use App\Support\Safety\LiveWriteGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(LiveWriteGuard $guard, ActionInbox $inbox): View
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        $today = now()->startOfDay();
        $monthStart = now()->startOfMonth();
        $lastMonthStart = now()->subMonthNoOverflow()->startOfMonth();
        $lastMonthEnd = now()->subMonthNoOverflow()->endOfMonth();

        $paidStatuses = [OrderStatus::Processing, OrderStatus::Completed, OrderStatus::OnHold];

        $revenueQuery = Order::query()->whereIn('status', $paidStatuses);
        $monthlyRevenue = (float) (clone $revenueQuery)->where('placed_at', '>=', $monthStart)->sum('grand_total');
        $todayRevenue = (float) (clone $revenueQuery)->where('placed_at', '>=', $today)->sum('grand_total');

        $ordersToday = Order::query()->where('placed_at', '>=', $today)->count();
        $ordersThisMonth = Order::query()->where('placed_at', '>=', $monthStart)->count();
        $ordersLastMonth = Order::query()
            ->whereBetween('placed_at', [$lastMonthStart, $lastMonthEnd])
            ->count();
        $orderGrowth = $ordersLastMonth > 0
            ? (int) round((($ordersThisMonth - $ordersLastMonth) / $ordersLastMonth) * 100)
            : ($ordersThisMonth > 0 ? 100 : 0);

        $averageOrder = (float) (clone $revenueQuery)->where('placed_at', '>=', $monthStart)->avg('grand_total');

        $outOfStock = Product::query()
            ->where('manage_stock', true)
            ->where(function ($q): void {
                $q->where('stock_quantity', '<=', 0)
                    ->orWhere('stock_status', StockStatus::OutOfStock);
            })
            ->count();

        $lowStock = Product::query()
            ->where('manage_stock', true)
            ->whereNotNull('low_stock_threshold')
            ->whereColumn('stock_quantity', '<=', 'low_stock_threshold')
            ->where('stock_quantity', '>', 0)
            ->count();

        $statusBreakdown = Order::query()
            ->select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->get()
            ->map(fn ($row): array => [
                'status' => $row->status instanceof OrderStatus ? $row->status : OrderStatus::tryFrom((string) $row->status),
                'total' => (int) $row->total,
            ])
            ->filter(fn (array $row): bool => $row['status'] instanceof OrderStatus)
            ->values();

        $statusTotal = max(1, (int) $statusBreakdown->sum('total'));
        $statusBreakdown = $statusBreakdown->map(fn (array $row): array => [
            ...$row,
            'pct' => round(($row['total'] / $statusTotal) * 100, 1),
        ]);

        $topProducts = OrderItem::query()
            ->select('product_id', 'name', DB::raw('SUM(quantity) as sold_qty'), DB::raw('SUM(total) as revenue'))
            ->groupBy('product_id', 'name')
            ->orderByDesc('sold_qty')
            ->limit(5)
            ->get();

        $topSoldMax = max(1, (int) $topProducts->max('sold_qty'));

        $dailyFrom = now()->subDays(13)->startOfDay();
        $dailyRaw = Order::query()
            ->whereIn('status', $paidStatuses)
            ->where('placed_at', '>=', $dailyFrom)
            ->select(
                DB::raw('DATE(placed_at) as day'),
                DB::raw('COUNT(*) as orders'),
                DB::raw('SUM(grand_total) as revenue'),
            )
            ->groupBy(DB::raw('DATE(placed_at)'))
            ->pluck('revenue', 'day')
            ->map(fn ($v): float => (float) $v);

        $dailyOrders = Order::query()
            ->where('placed_at', '>=', $dailyFrom)
            ->select(DB::raw('DATE(placed_at) as day'), DB::raw('COUNT(*) as orders'))
            ->groupBy(DB::raw('DATE(placed_at)'))
            ->pluck('orders', 'day')
            ->map(fn ($v): int => (int) $v);

        $dailyRevenue = collect();
        $maxDaily = 0.0;
        for ($i = 13; $i >= 0; $i--) {
            $day = now()->subDays($i)->startOfDay();
            $key = $day->toDateString();
            $revenue = (float) ($dailyRaw[$key] ?? 0);
            $maxDaily = max($maxDaily, $revenue);
            $dailyRevenue->push([
                'date' => $key,
                'label' => $day->translatedFormat('d M'),
                'short' => $day->format('d'),
                'revenue' => $revenue,
                'orders' => (int) ($dailyOrders[$key] ?? 0),
            ]);
        }
        $dailyRevenue = $dailyRevenue->map(fn (array $row): array => [
            ...$row,
            'pct' => $maxDaily > 0 ? round(($row['revenue'] / $maxDaily) * 100, 1) : 0.0,
        ]);

        $recentOrders = Order::query()
            ->with('customer')
            ->latest('placed_at')
            ->latest('id')
            ->limit(8)
            ->get();

        $actionItems = $inbox->for($user);

        return view('admin.dashboard', [
            'safety' => $guard->status(),
            'recentActivity' => ActivityLog::query()->latest()->limit(8)->get(),
            'actionItems' => $actionItems,
            'actionItemCount' => count($actionItems),
            'monthlyRevenue' => $monthlyRevenue,
            'todayRevenue' => $todayRevenue,
            'ordersToday' => $ordersToday,
            'ordersThisMonth' => $ordersThisMonth,
            'orderGrowth' => $orderGrowth,
            'averageOrder' => $averageOrder,
            'outOfStock' => $outOfStock,
            'lowStock' => $lowStock,
            'statusBreakdown' => $statusBreakdown,
            'topProducts' => $topProducts,
            'topSoldMax' => $topSoldMax,
            'dailyRevenue' => $dailyRevenue,
            'recentOrders' => $recentOrders,
        ]);
    }
}
