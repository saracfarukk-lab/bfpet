<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Safety\LiveWriteGuard;
use Illuminate\View\View;

class IntegrationSettingsController extends Controller
{
    public function __invoke(LiveWriteGuard $guard): View
    {
        $paytr = config('kosar.payments.paytr', []);
        $nkolay = config('kosar.payments.nkolay', []);
        $telegram = config('kosar.notifications.telegram', []);
        $common = config('kosar.common_panel', []);

        return view('admin.integrations.index', [
            'safety' => $guard->status(),
            'methods' => config('kosar.payments.methods', []),
            'paytrConfigured' => filled($paytr['merchant_id'] ?? null) && filled($paytr['merchant_key'] ?? null),
            'paytrTestMode' => (bool) ($paytr['test_mode'] ?? true),
            'paytrMerchantId' => (string) ($paytr['merchant_id'] ?? ''),
            'nkolayConfigured' => (filled($nkolay['sx'] ?? null) || filled($nkolay['client_code'] ?? null))
                && filled($nkolay['secret'] ?? null),
            'nkolayTestMode' => (bool) ($nkolay['test_mode'] ?? true),
            'telegramEnabled' => (bool) ($telegram['enabled'] ?? false),
            'telegramConfigured' => filled($telegram['bot_token'] ?? null) && filled($telegram['chat_id'] ?? null),
            'commonPanelEnabled' => (bool) ($common['enabled'] ?? false),
            'commonPanelEndpoint' => (string) ($common['endpoint'] ?? ''),
            'shipping' => [
                'flat_rate' => (float) config('kosar.shipping.flat_rate_amount', 0),
                'free_enabled' => (bool) config('kosar.shipping.free_shipping_enabled'),
                'free_min' => (float) config('kosar.shipping.free_shipping_min_total', 0),
                'carriers' => config('kosar.shipping.carriers', []),
            ],
        ]);
    }
}
