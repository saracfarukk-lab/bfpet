<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use App\Models\SearchLog;
use App\Models\VisitorSession;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AnalyticsController extends Controller
{
    public function index(Request $request): View
    {
        $sessions = VisitorSession::query()
            ->with('customer')
            ->orderByDesc('last_seen_at')
            ->paginate(40);

        $abandoned = Cart::query()
            ->with(['customer', 'items.product'])
            ->withCount('items')
            ->whereHas('items')
            ->where('last_activity_at', '<', now()->subHours(2))
            ->orderByDesc('last_activity_at')
            ->limit(20)
            ->get();

        return view('admin.analytics.index', [
            'sessions' => $sessions,
            'abandoned' => $abandoned,
            'totals' => [
                'sessions' => VisitorSession::query()->count(),
                'views' => (int) VisitorSession::query()->sum('page_views'),
                'searches' => SearchLog::query()->count(),
            ],
        ]);
    }

    public function destroyAbandonedCart(Cart $cart): RedirectResponse
    {
        $cart->items()->delete();
        $cart->delete();

        return back()->with('status', 'Terk edilen sepet silindi.');
    }
}
