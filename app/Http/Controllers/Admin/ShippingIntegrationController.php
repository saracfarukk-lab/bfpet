<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Shipping\CarrierManager;
use App\Support\Audit\ActivityLogger;
use App\Support\CarrierConfig;
use App\Support\Settings\RuntimeOverlay;
use App\Support\Settings\SettingsRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ShippingIntegrationController extends Controller
{
    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly RuntimeOverlay $overlay,
        private readonly ActivityLogger $logger,
        private readonly CarrierConfig $carriers,
        private readonly CarrierManager $carrierManager,
    ) {}

    public function edit(): View
    {
        return view('admin.integrations.shipping', [
            'flatRate' => (float) config('kosar.shipping.flat_rate_amount', 0),
            'flatLabel' => (string) config('kosar.shipping.flat_rate_label'),
            'freeEnabled' => (bool) config('kosar.shipping.free_shipping_enabled'),
            'freeMin' => (float) config('kosar.shipping.free_shipping_min_total', 0),
            'carriers' => config('kosar.shipping.carriers', []),
            'dhl' => $this->carriers->dhlPanelValues(),
            'providers' => collect($this->carrierManager->all())->map(fn ($p) => [
                'key' => $p->key(),
                'label' => $p->label(),
                'configured' => $p->isConfigured(),
            ]),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'flat_rate_amount' => ['nullable', 'numeric', 'min:0'],
            'flat_rate_label' => ['nullable', 'string', 'max:120'],
            'free_shipping_enabled' => ['sometimes', 'boolean'],
            'free_shipping_min_total' => ['nullable', 'numeric', 'min:0'],
            'default_carrier' => ['nullable', 'in:manual,dhl'],
            'dhl_enabled' => ['sometimes', 'boolean'],
            'dhl_sandbox' => ['sometimes', 'boolean'],
            'dhl_base_url' => ['nullable', 'string', 'max:255'],
            'dhl_client_id' => ['nullable', 'string', 'max:255'],
            'dhl_client_secret' => ['nullable', 'string', 'max:255'],
            'dhl_customer_number' => ['nullable', 'string', 'max:64'],
            'dhl_account_number' => ['nullable', 'string', 'max:64'],
            'dhl_sender_name' => ['nullable', 'string', 'max:120'],
            'dhl_sender_phone' => ['nullable', 'string', 'max:30'],
            'dhl_sender_email' => ['nullable', 'email', 'max:150'],
            'dhl_sender_address' => ['nullable', 'string', 'max:255'],
            'dhl_sender_city' => ['nullable', 'string', 'max:80'],
            'dhl_sender_postal_code' => ['nullable', 'string', 'max:12'],
        ]);

        $this->settings->set('shipping', 'flat_rate_amount', $data['flat_rate_amount'] ?? 0, 'float');
        $this->settings->set('shipping', 'flat_rate_label', $data['flat_rate_label'] ?? 'Standart kargo', 'string');
        $this->settings->set('shipping', 'free_shipping_enabled', $request->boolean('free_shipping_enabled'), 'bool');
        $this->settings->set('shipping', 'free_shipping_min_total', $data['free_shipping_min_total'] ?? 0, 'float');
        $this->settings->set('shipping', 'default_carrier', $data['default_carrier'] ?? 'manual', 'string');
        $this->settings->set('shipping', 'dhl_enabled', $request->boolean('dhl_enabled'), 'bool');
        $this->settings->set('shipping', 'dhl_sandbox', $request->boolean('dhl_sandbox'), 'bool');

        foreach ([
            'dhl_base_url', 'dhl_client_id', 'dhl_customer_number', 'dhl_account_number',
            'dhl_sender_name', 'dhl_sender_phone', 'dhl_sender_email', 'dhl_sender_address',
            'dhl_sender_city', 'dhl_sender_postal_code',
        ] as $key) {
            if (array_key_exists($key, $data)) {
                $this->settings->set('shipping', $key, $data[$key] ?? '', 'string');
            }
        }

        if (filled($data['dhl_client_secret'] ?? null)) {
            $this->settings->set('shipping', 'dhl_client_secret', $data['dhl_client_secret'], 'string', true);
        }

        $this->overlay->apply();
        $this->logger->log('integrations.shipping', 'Kargo / DHL ayarları güncellendi.');

        return back()->with('status', 'Kargo ayarları kaydedildi. Canlı DHL için KOSAR_ALLOW_SHIPPING_LIVE açık olmalıdır.');
    }

    public function testDhl(): RedirectResponse
    {
        $result = $this->carrierManager->provider('dhl')->testConnection();

        return back()->with(
            $result['ok'] ? 'status' : 'error',
            $result['message'] ?? ($result['ok'] ? 'Bağlantı OK' : 'Bağlantı başarısız'),
        );
    }
}
