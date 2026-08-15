<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cart;
use Illuminate\View\View;

class AbandonedCartController extends Controller
{
    public function index(): View
    {
        $carts = Cart::query()
            ->with(['customer', 'items.product'])
            ->withCount('items')
            ->whereHas('items')
            ->where(function ($query): void {
                $query->whereNull('customer_id')
                    ->orWhereHas('customer');
            })
            ->where('last_activity_at', '<', now()->subHours(2))
            ->orderByDesc('last_activity_at')
            ->paginate(30);

        return view('admin.analytics.abandoned-carts', compact('carts'));
    }
}
