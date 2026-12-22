<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit\ActivityLogger;
use App\Support\Safety\LiveWriteGuard;
use App\Support\Settings\Catalog;
use App\Support\Settings\RuntimeOverlay;
use App\Support\Settings\SettingsRepository;
use App\Support\Settings\StorefrontPreview;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

class SettingController extends Controller
{
    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly RuntimeOverlay $overlay,
        private readonly ActivityLogger $logger,
    ) {}

    public function edit(): View
    {
        return view('admin.settings.edit', [
            'sections' => Catalog::sections(),
            'values' => $this->currentValues(),
            'previewActive' => StorefrontPreview::active(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $rules = [];

        foreach (Catalog::fields() as $field) {
            $name = $field['group'].'.'.$field['key'];
            $rules[$name] = match ($field['type']) {
                'checkbox' => ['sometimes', 'boolean'],
                'email' => ['nullable', 'email', 'max:190'],
                'url', 'image' => ['nullable', 'string', 'max:500'],
                'number' => ['nullable', 'numeric', 'min:0'],
                'textarea' => ['nullable', 'string', 'max:4000'],
                default => ['nullable', 'string', 'max:500'],
            };
        }

        $request->validate($rules);

        foreach (Catalog::fields() as $field) {
            $groupValues = (array) $request->input($field['group'], []);

            if (! array_key_exists($field['key'], $groupValues)) {
                continue;
            }

            $value = $field['type'] === 'checkbox'
                ? $request->boolean($field['group'].'.'.$field['key'])
                : $groupValues[$field['key']];

            if ($field['cast'] === 'float' && $value === '') {
                $value = 0;
            }

            $this->settings->set($field['group'], $field['key'], $value, $field['cast']);
        }

        StorefrontPreview::stop();
        $this->overlay->apply();
        $this->logger->log('settings.updated', 'Vitrin ayarları güncellendi.');

        return back()->with('status', 'Ayarlar kaydedildi. Canlı ödeme ve pazaryeri bayrakları bu ekrandan değişmez.');
    }

    public function previewStart(Request $request): RedirectResponse
    {
        $rules = [];

        foreach (Catalog::fields() as $field) {
            $name = $field['group'].'.'.$field['key'];
            $rules[$name] = match ($field['type']) {
                'checkbox' => ['sometimes', 'boolean'],
                'email' => ['nullable', 'email', 'max:190'],
                'url', 'image' => ['nullable', 'string', 'max:500'],
                'number' => ['nullable', 'numeric', 'min:0'],
                'textarea' => ['nullable', 'string', 'max:4000'],
                default => ['nullable', 'string', 'max:500'],
            };
        }

        $request->validate($rules);

        $values = StorefrontPreview::collectFromRequest($request);

        if ($values === []) {
            return back()->withErrors(['storefront.announcement' => 'Önizlenecek en az bir alan doldurun.']);
        }

        StorefrontPreview::start($values);
        $this->logger->log('settings.preview.start', 'Vitrin ayar önizlemesi açıldı.');

        return redirect('/')->with('status', 'Önizleme modu aktif — kaydetmeden vitrinde görürsünüz.');
    }

    public function previewStop(): RedirectResponse
    {
        StorefrontPreview::stop();
        $this->logger->log('settings.preview.stop', 'Vitrin ayar önizlemesi kapatıldı.');

        return redirect()->route('admin.settings.edit')->with('status', 'Önizleme modu kapatıldı.');
    }

    public function testSmtp(Request $request, LiveWriteGuard $guard): RedirectResponse
    {
        $data = $request->validate([
            'test_email' => ['required', 'email', 'max:190'],
        ]);

        try {
            $guard->run(
                LiveWriteGuard::CHANNEL_NOTIFICATIONS,
                'mail.smtp_test',
                function () use ($data): bool {
                    Mail::raw(
                        config('kosar.site.organization_name').' panel SMTP test mesajı — '.now()->toDateTimeString(),
                        function ($message) use ($data): void {
                            $message->to($data['test_email'])->subject('SMTP test · '.config('kosar.site.organization_name'));
                        },
                    );

                    return true;
                },
                fn (): bool => true,
                ['email' => $data['test_email']],
            );
        } catch (Throwable $e) {
            return back()->withErrors(['test_email' => 'SMTP hatası: '.$e->getMessage()]);
        }

        return back()->with('status', 'SMTP test işlendi. Canlı bildirim kapalıysa dry-run uygulanır.');
    }

    /**
     * @return array<string, mixed>
     */
    private function currentValues(): array
    {
        $values = [];

        foreach (Catalog::fields() as $field) {
            $stored = $this->settings->get($field['group'], $field['key']);
            $values[$field['group'].'.'.$field['key']] = $stored ?? config($field['config']);
        }

        return $values;
    }
}
