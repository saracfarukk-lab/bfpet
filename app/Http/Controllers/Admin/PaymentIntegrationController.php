<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit\ActivityLogger;
use App\Support\Settings\RuntimeOverlay;
use App\Support\Settings\SettingsRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentIntegrationController extends Controller
{
    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly RuntimeOverlay $overlay,
        private readonly ActivityLogger $logger,
    ) {}

    public function index(): View
    {
        $methods = config('kosar.payments.methods', []);
        $paytr = config('kosar.payments.paytr', []);
        $nkolay = config('kosar.payments.nkolay', []);

        return view('admin.integrations.payment.index', [
            'methods' => $methods,
            'paytrConfigured' => filled($paytr['merchant_id'] ?? null) && filled($paytr['merchant_key'] ?? null),
            'nkolayConfigured' => filled($nkolay['client_code'] ?? null) && filled($nkolay['secret'] ?? null),
        ]);
    }

    public function editPaytr(): View
    {
        return view('admin.integrations.payment.paytr', [
            'values' => [
                'merchant_id' => (string) ($this->settings->get('payments', 'paytr_merchant_id') ?? config('kosar.payments.paytr.merchant_id')),
                'test_mode' => (bool) ($this->settings->get('payments', 'paytr_test_mode') ?? config('kosar.payments.paytr.test_mode')),
                'has_key' => filled(config('kosar.payments.paytr.merchant_key')),
                'has_salt' => filled(config('kosar.payments.paytr.merchant_salt')),
            ],
            'callbackUrl' => url('/odeme/paytr/bildirim'),
        ]);
    }

    public function updatePaytr(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'merchant_id' => ['nullable', 'string', 'max:64'],
            'merchant_key' => ['nullable', 'string', 'max:255'],
            'merchant_salt' => ['nullable', 'string', 'max:255'],
            'test_mode' => ['sometimes', 'boolean'],
        ]);

        $this->settings->set('payments', 'paytr_merchant_id', $data['merchant_id'] ?? '', 'string');
        $this->settings->set('payments', 'paytr_test_mode', $request->boolean('test_mode'), 'bool');

        if ($request->filled('merchant_key')) {
            $this->settings->set('payments', 'paytr_merchant_key', $data['merchant_key'], 'string', true);
        }
        if ($request->filled('merchant_salt')) {
            $this->settings->set('payments', 'paytr_merchant_salt', $data['merchant_salt'], 'string', true);
        }

        $this->applyPaymentOverlay();
        $this->logger->log('integrations.paytr', 'PayTR ayarları güncellendi.');

        return back()->with('status', 'PayTR ayarları kaydedildi. Canlı tahsilat için .env bayrakları ayrıca açılmalıdır.');
    }

    public function editNkolay(): View
    {
        return view('admin.integrations.payment.nkolay', [
            'values' => [
                'client_code' => (string) ($this->settings->get('payments', 'nkolay_client_code') ?? config('kosar.payments.nkolay.client_code')),
                'client_username' => (string) ($this->settings->get('payments', 'nkolay_client_username') ?? config('kosar.payments.nkolay.client_username')),
                'test_mode' => (bool) ($this->settings->get('payments', 'nkolay_test_mode') ?? config('kosar.payments.nkolay.test_mode')),
                'has_secret' => filled(config('kosar.payments.nkolay.secret')),
                'has_password' => filled(config('kosar.payments.nkolay.client_password')),
            ],
            'callbackUrl' => url('/odeme/nkolay/bildirim'),
        ]);
    }

    public function updateNkolay(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'client_code' => ['nullable', 'string', 'max:120'],
            'client_username' => ['nullable', 'string', 'max:120'],
            'client_password' => ['nullable', 'string', 'max:255'],
            'secret' => ['nullable', 'string', 'max:255'],
            'test_mode' => ['sometimes', 'boolean'],
        ]);

        $this->settings->set('payments', 'nkolay_client_code', $data['client_code'] ?? '', 'string');
        $this->settings->set('payments', 'nkolay_client_username', $data['client_username'] ?? '', 'string');
        $this->settings->set('payments', 'nkolay_test_mode', $request->boolean('test_mode'), 'bool');

        if ($request->filled('client_password')) {
            $this->settings->set('payments', 'nkolay_client_password', $data['client_password'], 'string', true);
        }
        if ($request->filled('secret')) {
            $this->settings->set('payments', 'nkolay_secret', $data['secret'], 'string', true);
        }

        $this->applyPaymentOverlay();
        $this->logger->log('integrations.nkolay', 'Nkolay ayarları güncellendi.');

        return back()->with('status', 'Nkolay ayarları kaydedildi.');
    }

    private function applyPaymentOverlay(): void
    {
        $map = [
            'paytr_merchant_id' => 'kosar.payments.paytr.merchant_id',
            'paytr_merchant_key' => 'kosar.payments.paytr.merchant_key',
            'paytr_merchant_salt' => 'kosar.payments.paytr.merchant_salt',
            'paytr_test_mode' => 'kosar.payments.paytr.test_mode',
            'nkolay_client_code' => 'kosar.payments.nkolay.client_code',
            'nkolay_client_username' => 'kosar.payments.nkolay.client_username',
            'nkolay_client_password' => 'kosar.payments.nkolay.client_password',
            'nkolay_secret' => 'kosar.payments.nkolay.secret',
            'nkolay_test_mode' => 'kosar.payments.nkolay.test_mode',
        ];

        foreach ($map as $key => $configKey) {
            $value = $this->settings->get('payments', $key);
            if ($value !== null) {
                config([$configKey => $value]);
            }
        }

        $this->overlay->apply();
    }
}
