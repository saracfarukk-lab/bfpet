<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit\ActivityLogger;
use App\Support\Safety\LiveWriteGuard;
use App\Support\Settings\RuntimeOverlay;
use App\Support\Settings\SettingsRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\View\View;

class TelegramIntegrationController extends Controller
{
    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly RuntimeOverlay $overlay,
        private readonly ActivityLogger $logger,
        private readonly LiveWriteGuard $guard,
    ) {}

    public function edit(): View
    {
        $this->applyOverlay();

        return view('admin.integrations.telegram', [
            'enabled' => (bool) config('kosar.notifications.telegram.enabled'),
            'chatId' => (string) config('kosar.notifications.telegram.chat_id'),
            'hasToken' => filled(config('kosar.notifications.telegram.bot_token')),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enabled' => ['sometimes', 'boolean'],
            'bot_token' => ['nullable', 'string', 'max:120'],
            'chat_id' => ['nullable', 'string', 'max:64'],
        ]);

        $this->settings->set('notifications', 'telegram_enabled', $request->boolean('enabled'), 'bool');
        $this->settings->set('notifications', 'telegram_chat_id', $data['chat_id'] ?? '', 'string');

        if ($request->filled('bot_token')) {
            $this->settings->set('notifications', 'telegram_bot_token', $data['bot_token'], 'string', true);
        }

        $this->applyOverlay();
        $this->logger->log('integrations.telegram', 'Telegram ayarları güncellendi.');

        return back()->with('status', 'Telegram ayarları kaydedildi.');
    }

    public function test(): RedirectResponse
    {
        $this->applyOverlay();
        $token = (string) config('kosar.notifications.telegram.bot_token');
        $chatId = (string) config('kosar.notifications.telegram.chat_id');

        if ($token === '' || $chatId === '') {
            return back()->with('error', 'Önce bot token ve chat ID girin.');
        }

        $ok = false;
        $this->guard->run(
            LiveWriteGuard::CHANNEL_NOTIFICATIONS,
            'telegram.test',
            function () use ($token, $chatId, &$ok): bool {
                $response = Http::timeout(15)->post('https://api.telegram.org/bot'.$token.'/sendMessage', [
                    'chat_id' => $chatId,
                    'text' => config('kosar.site.organization_name').' panel test bildirimi · '.now()->format('d.m.Y H:i'),
                ]);
                $ok = $response->successful();

                return $ok;
            },
            function () use (&$ok): bool {
                $ok = true;

                return true;
            },
        );

        return back()->with(
            $ok ? 'status' : 'error',
            $ok ? 'Test bildirimi işlendi (canlı kapalıysa dry-run).' : 'Test bildirimi gönderilemedi.',
        );
    }

    private function applyOverlay(): void
    {
        $map = [
            'telegram_enabled' => 'kosar.notifications.telegram.enabled',
            'telegram_bot_token' => 'kosar.notifications.telegram.bot_token',
            'telegram_chat_id' => 'kosar.notifications.telegram.chat_id',
        ];

        foreach ($map as $key => $configKey) {
            $value = $this->settings->get('notifications', $key);
            if ($value !== null) {
                config([$configKey => $value]);
            }
        }

        $this->overlay->apply();
    }
}
