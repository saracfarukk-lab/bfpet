<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Audit\ActivityLogger;
use App\Support\ThemeSettings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ThemeController extends Controller
{
    public function __construct(private readonly ActivityLogger $logger) {}

    public function edit(): View
    {
        return view('admin.theme.edit', [
            'values' => ThemeSettings::published(),
            'presets' => ThemeSettings::PRESETS,
            'fonts' => ThemeSettings::FONTS,
            'backups' => ThemeSettings::backups(),
            'backupLimit' => ThemeSettings::BACKUP_LIMIT,
            'customCssMax' => ThemeSettings::CUSTOM_CSS_MAX_LENGTH,
            'previewActive' => ThemeSettings::previewValues() !== null,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $values = ThemeSettings::sanitize($this->validatedTheme($request));
        ThemeSettings::put($values);
        ThemeSettings::queueClearPreviewCookie();

        $this->logger->log('theme.updated', 'Tema ayarları yayınlandı.');

        return redirect()
            ->route('admin.theme.edit')
            ->with('status', 'Tema yayınlandı. CSS değişkenleri vitrinde uygulanır; Blade sınıfları değişmez.');
    }

    public function preview(Request $request): RedirectResponse
    {
        $values = ThemeSettings::sanitize($this->validatedTheme($request));
        ThemeSettings::queuePreviewCookie($values);

        $this->logger->log('theme.preview', 'Tema önizleme cookie açıldı.');

        return redirect('/')
            ->with('status', 'Tema önizleme modu aktif (cookie). Beğenirseniz panelden yayınlayın.');
    }

    public function clearPreview(): RedirectResponse
    {
        ThemeSettings::queueClearPreviewCookie();

        return redirect()
            ->route('admin.theme.edit')
            ->with('status', 'Tema önizlemesi kapatıldı.');
    }

    public function applyPreset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'preset' => ['required', 'string'],
            'mode' => ['required', 'in:preview,publish'],
        ]);

        if (! array_key_exists($data['preset'], ThemeSettings::PRESETS)) {
            return back()->withErrors(['preset' => 'Seçilen tema bulunamadı.']);
        }

        $values = ThemeSettings::presetValues($data['preset']);
        $name = ThemeSettings::presetName($data['preset']);

        if ($data['mode'] === 'preview') {
            ThemeSettings::queuePreviewCookie($values);

            return redirect('/')->with('status', $name.' önizleme modunda açıldı.');
        }

        ThemeSettings::put($values);
        ThemeSettings::queueClearPreviewCookie();
        $this->logger->log('theme.preset', "Tema preset yayınlandı: {$name}");

        return redirect()
            ->route('admin.theme.edit')
            ->with('status', $name.' yayınlandı.');
    }

    public function reset(): RedirectResponse
    {
        ThemeSettings::createBackup('Sıfırlama öncesi otomatik yedek');
        ThemeSettings::resetToDefaults();
        ThemeSettings::queueClearPreviewCookie();
        $this->logger->log('theme.reset', 'Tema varsayılana döndürüldü.');

        return redirect()
            ->route('admin.theme.edit')
            ->with('status', 'Tema varsayılan ayarlara döndürüldü. Önceki durum yedeklendi.');
    }

    public function createBackup(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'backup_name' => ['nullable', 'string', 'max:80'],
        ]);

        $backup = ThemeSettings::createBackup($data['backup_name'] ?? null);
        $this->logger->log('theme.backup', 'Tema yedeği oluşturuldu: '.$backup['name']);

        return redirect()
            ->route('admin.theme.edit')
            ->with('status', $backup['name'].' oluşturuldu.');
    }

    public function restoreBackup(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'backup_id' => ['required', 'string', 'max:80'],
        ]);

        if (! ThemeSettings::restoreBackup($data['backup_id'])) {
            return back()->withErrors(['backup_id' => 'Yedek bulunamadı veya geri yüklenemedi.']);
        }

        ThemeSettings::queueClearPreviewCookie();
        $this->logger->log('theme.restore', 'Tema yedeği geri yüklendi.');

        return redirect()
            ->route('admin.theme.edit')
            ->with('status', 'Tema yedeği geri yüklendi. Geri yükleme öncesi mevcut tema otomatik yedeklendi.');
    }

    public function deleteBackup(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'backup_id' => ['required', 'string', 'max:80'],
        ]);

        if (! ThemeSettings::deleteBackup($data['backup_id'])) {
            return back()->withErrors(['backup_id' => 'Silinecek yedek bulunamadı.']);
        }

        return redirect()
            ->route('admin.theme.edit')
            ->with('status', 'Tema yedeği silindi.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validatedTheme(Request $request): array
    {
        return $request->validate([
            'brand' => ['required', 'string', 'max:20'],
            'accent' => ['required', 'string', 'max:20'],
            'radius' => ['required', 'numeric', 'min:0', 'max:24'],
            'font' => ['required', 'string', 'in:'.implode(',', array_keys(ThemeSettings::FONTS))],
            'custom_css' => ['nullable', 'string', 'max:'.ThemeSettings::CUSTOM_CSS_MAX_LENGTH],
        ]);
    }
}
