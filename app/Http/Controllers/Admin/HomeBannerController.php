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
        $home = config('kosar.storefront.home', []);

        return view('admin.home-banners.builder', [
            'hero' => $home['hero_banner'] ?? [],
            'wide' => $home['wide_banner'] ?? [],
            'promo' => $home['promo_banners'][0] ?? [],
        ]);
    }

    public function save(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'hero_image' => ['nullable', 'string', 'max:500'],
            'hero_url' => ['nullable', 'string', 'max:500'],
            'hero_button' => ['nullable', 'string', 'max:120'],
            'wide_image' => ['nullable', 'string', 'max:500'],
            'wide_title' => ['nullable', 'string', 'max:190'],
            'wide_url' => ['nullable', 'string', 'max:500'],
            'promo_image' => ['nullable', 'string', 'max:500'],
            'promo_url' => ['nullable', 'string', 'max:500'],
            'promo_label' => ['nullable', 'string', 'max:120'],
        ]);

        $map = [
            'home_hero_image' => ['kosar.storefront.home.hero_banner.image', $data['hero_image'] ?? ''],
            'home_hero_url' => ['kosar.storefront.home.hero_banner.url', $data['hero_url'] ?? ''],
            'home_hero_button' => ['kosar.storefront.home.hero_banner.button', $data['hero_button'] ?? ''],
            'home_wide_image' => ['kosar.storefront.home.wide_banner.image', $data['wide_image'] ?? ''],
            'home_wide_title' => ['kosar.storefront.home.wide_banner.title', $data['wide_title'] ?? ''],
            'home_wide_url' => ['kosar.storefront.home.wide_banner.url', $data['wide_url'] ?? ''],
        ];

        foreach ($map as $key => [$config, $value]) {
            $this->settings->set('storefront', $key, $value, 'string');
            config([$config => $value]);
        }

        if (($data['promo_image'] ?? '') !== '') {
            $promos = config('kosar.storefront.home.promo_banners', []);
            $promos[0] = array_merge($promos[0] ?? [], [
                'image' => $data['promo_image'],
                'url' => $data['promo_url'] ?? ($promos[0]['url'] ?? ''),
                'label' => $data['promo_label'] ?? ($promos[0]['label'] ?? 'Detayları Gör'),
            ]);
            $this->settings->set('storefront', 'home_promo_banners', $promos, 'json');
            config(['kosar.storefront.home.promo_banners' => $promos]);
        }

        $this->overlay->apply();
        $this->logger->log('home_banners.saved', 'Anasayfa bannerları kaydedildi.');

        return back()->with('status', 'Anasayfa düzeni kaydedildi.');
    }
}
