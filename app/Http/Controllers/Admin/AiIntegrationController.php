<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Ai\OpenAiService;
use App\Support\Audit\ActivityLogger;
use App\Support\Settings\SettingsRepository;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AiIntegrationController extends Controller
{
    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly OpenAiService $openAi,
        private readonly ActivityLogger $logger,
    ) {}

    public function edit(): View
    {
        return view('admin.integrations.ai', [
            'configured' => $this->openAi->isConfigured(),
            'model' => $this->openAi->model(),
            'hasKey' => $this->openAi->apiKey() !== '',
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'openai_api_key' => ['nullable', 'string', 'max:255'],
            'openai_model' => ['nullable', 'string', 'max:64'],
        ]);

        $model = trim((string) ($data['openai_model'] ?? ''));
        $this->settings->set(
            'integrations',
            'openai_model',
            $model !== '' ? $model : 'gpt-4o-mini',
            'string',
        );

        $key = trim((string) ($data['openai_api_key'] ?? ''));

        if ($key !== '') {
            $this->settings->set('integrations', 'openai_api_key', $key, 'string', encrypted: true);
        }

        if ($request->boolean('clear_key')) {
            $this->settings->forget('integrations', 'openai_api_key');
        }

        $this->logger->log('integrations.ai.updated', 'OpenAI ayarları güncellendi');

        return back()->with('status', 'AI ayarları kaydedildi. Anahtar boş bırakılırsa mevcut değer korunur.');
    }
}
