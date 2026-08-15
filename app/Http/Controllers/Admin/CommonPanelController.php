<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\DispatchStatus;
use App\Http\Controllers\Controller;
use App\Models\CommonPanelDispatch;
use App\Models\Order;
use App\Services\CommonPanel\CommonPanelDispatcher;
use App\Support\Audit\ActivityLogger;
use App\Support\Safety\LiveWriteGuard;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CommonPanelController extends Controller
{
    public function __construct(
        private readonly CommonPanelDispatcher $dispatcher,
        private readonly ActivityLogger $logger,
    ) {}

    public function index(Request $request): View
    {
        $dispatches = CommonPanelDispatch::query()
            ->with('order')
            ->when($request->string('q')->value(), function (Builder $query, string $term): void {
                $query->where(function (Builder $q) use ($term): void {
                    $q->where('remote_id', 'like', "%{$term}%")
                        ->orWhereHas('order', fn (Builder $order) => $order->where('number', 'like', "%{$term}%"));
                });
            })
            ->when($request->filled('status'), fn (Builder $q) => $q->where('status', $request->string('status')))
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('admin.common-panel.index', [
            'dispatches' => $dispatches,
            'statuses' => DispatchStatus::cases(),
            'live' => app(LiveWriteGuard::class)->allows(LiveWriteGuard::CHANNEL_COMMON_PANEL),
        ]);
    }

    public function retry(CommonPanelDispatch $dispatch): RedirectResponse
    {
        $dispatch->loadMissing('order.items');

        if ($dispatch->order === null) {
            return back()->withErrors(['dispatch' => 'Sipariş bulunamadı.']);
        }

        $this->dispatcher->queue($dispatch->order, force: true);
        $this->logger->log('common_panel.retry', "Ortak Panel tekrar gönderildi: {$dispatch->order->number}", $dispatch->order);

        return back()->with('status', 'Ortak Panel gönderimi tekrar denendi (canlı kapalıysa dry-run kaydı oluşur).');
    }

    public function sendOrder(Order $order): RedirectResponse
    {
        $order->loadMissing('items');
        $this->dispatcher->queue($order, force: true);
        $this->logger->log('common_panel.retry', "Ortak Panel tekrar gönderildi: {$order->number}", $order);

        return back()->with('status', 'Ortak Panel gönderimi tekrar denendi (canlı kapalıysa dry-run kaydı oluşur).');
    }
}
