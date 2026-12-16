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

class HomeBannerController extends Controller
{
    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly RuntimeOverlay $overlay,
        private readonly ActivityLogger $logger,
    ) {}

    public function builder(): View
    {
        $b2c = (array) config('bfpet.b2c', []);
        $brands = (array) ($b2c['brands'] ?? []);
        $listings = (array) ($b2c['listings'] ?? []);

        return view('admin.home-banners.builder', [
            'heroHeading' => $this->settings->get('storefront', 'home_hero_heading', 'Kedi ve köpekler için el yapımı oyuncak, kıyafet ve aksesuar'),
            'heroText' => $this->settings->get('storefront', 'home_hero_text', 'Her düğüm Türkiye\'de, tek tek örülüyor.'),
            'heroImage' => $this->settings->get('storefront', 'home_hero_image', '/images/home/banner-hero.jpg'),
            'pawEnabled' => (bool) $this->settings->get('storefront', 'home_paw_enabled', true),
            'lupoxHeading' => $brands['lupox']['heading'] ?? 'LUPOX Köpek Ürünleri',
            'mynxHeading' => $brands['mynx']['heading'] ?? 'MYNX Kedi Ürünleri',
            'arrivalsTitle' => $listings['arrivals']['title'] ?? 'Yeni Gelenler',
            'bestsellersTitle' => $listings['bestsellers']['title'] ?? 'Çok Satanlar',
            'campaignsTitle' => $listings['campaigns']['title'] ?? 'Kampanyalar',
            'trust' => array_values(config('kosar.storefront.trust', [])),
        ]);
    }

    public function save(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'hero_heading' => ['nullable', 'string', 'max:190'],
            'hero_text' => ['nullable', 'string', 'max:500'],
            'hero_image' => ['nullable', 'string', 'max:500'],
            'paw_enabled' => ['nullable', 'string'],
            'lupox_heading' => ['nullable', 'string', 'max:190'],
            'mynx_heading' => ['nullable', 'string', 'max:190'],
            'arrivals_title' => ['nullable', 'string', 'max:190'],
            'bestsellers_title' => ['nullable', 'string', 'max:190'],
            'campaigns_title' => ['nullable', 'string', 'max:190'],
            'trust' => ['nullable', 'array', 'max:8'],
            'trust.*.title' => ['nullable', 'string', 'max:190'],
            'trust.*.text' => ['nullable', 'string', 'max:1000'],
            'trust.*.icon' => ['nullable', 'string', 'max:500'],
            'trust.*.icon_fallback' => ['nullable', 'string', 'max:500'],
        ]);

        $this->settings->set('storefront', 'home_hero_heading', trim((string) ($data['hero_heading'] ?? '')));
        $this->settings->set('storefront', 'home_hero_text', trim((string) ($data['hero_text'] ?? '')));
        $this->settings->set('storefront', 'home_hero_image', trim((string) ($data['hero_image'] ?? '')));
        $this->settings->set('storefront', 'home_paw_enabled', $request->boolean('paw_enabled') ? '1' : '0');
        $this->settings->set('storefront', 'home_lupox_heading', trim((string) ($data['lupox_heading'] ?? '')));
        $this->settings->set('storefront', 'home_mynx_heading', trim((string) ($data['mynx_heading'] ?? '')));
        $this->settings->set('storefront', 'home_arrivals_title', trim((string) ($data['arrivals_title'] ?? '')));
        $this->settings->set('storefront', 'home_bestsellers_title', trim((string) ($data['bestsellers_title'] ?? '')));
        $this->settings->set('storefront', 'home_campaigns_title', trim((string) ($data['campaigns_title'] ?? '')));

        $trust = $this->filterRows($data['trust'] ?? [], ['title'], [
            'title' => '',
            'text' => '',
            'icon' => '',
            'icon_fallback' => '',
        ]);
        $this->settings->set('storefront', 'home_trust', $trust, 'json');

        $this->overlay->apply();
        $this->logger->log('home_banners.saved', 'Anasayfa içerikleri kaydedildi.');

        return back()->with('status', 'Anasayfa içerikleri kaydedildi. Değişiklikler hemen vitrine yansır.');
    }

    /**
     * @param  array<string, mixed>  $row
     * @return array<string, string>
     */
    private function normalizeAssoc(array $row): array
    {
        $out = [];

        foreach ($row as $key => $value) {
            if ($value === null) {
                $out[(string) $key] = '';
                continue;
            }
            $out[(string) $key] = is_string($value) ? trim($value) : (string) $value;
        }

        return $out;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  list<string>  $requiredAny
     * @param  array<string, string>  $defaults
     * @return list<array<string, string>>
     */
    private function filterRows(array $rows, array $requiredAny, array $defaults): array
    {
        $out = [];

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }

            $normalized = $defaults;
            foreach ($defaults as $key => $default) {
                $value = $row[$key] ?? $default;
                $normalized[$key] = is_string($value) ? trim($value) : (string) $value;
            }

            $hasContent = false;
            foreach ($requiredAny as $key) {
                if (($normalized[$key] ?? '') !== '') {
                    $hasContent = true;
                    break;
                }
            }

            if ($hasContent) {
                $out[] = $normalized;
            }
        }

        return $out;
    }
}
