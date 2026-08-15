<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\InquiryStatus;
use App\Enums\OrderStatus;
use App\Enums\StockStatus;
use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\ContactInquiry;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Support\Safety\LiveWriteGuard;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(LiveWriteGuard $guard): View
    {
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

        $topProducts = OrderItem::query()
            ->select('product_id', 'name', DB::raw('SUM(quantity) as sold_qty'), DB::raw('SUM(total) as revenue'))
            ->groupBy('product_id', 'name')
            ->orderByDesc('sold_qty')
            ->limit(5)
            ->get();

        $recentOrders = Order::query()
            ->with('customer')
            ->latest('placed_at')
            ->latest('id')
            ->limit(8)
            ->get();

        $unreadContacts = ContactInquiry::query()
            ->where('status', InquiryStatus::New)
            ->count();

        return view('admin.dashboard', [
            'safety' => $guard->status(),
            'userCount' => User::query()->where('is_active', true)->count(),
            'recentActivity' => ActivityLog::query()->latest()->limit(8)->get(),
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
            'recentOrders' => $recentOrders,
            'unreadContacts' => $unreadContacts,
        ]);
    }
}
