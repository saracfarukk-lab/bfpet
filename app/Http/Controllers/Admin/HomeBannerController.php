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
            'home' => $home,
            'hero' => $home['hero_banner'] ?? [],
            'wide' => $home['wide_banner'] ?? [],
            'promos' => array_values($home['promo_banners'] ?? []),
            'story' => [
                'story_title' => $home['story_title'] ?? '',
                'story_text' => $home['story_text'] ?? '',
                'story_image' => $home['story_image'] ?? '',
                'story_image_alt' => $home['story_image_alt'] ?? '',
            ],
            'testimonials' => array_values($home['testimonials'] ?? []),
            'stats' => array_values($home['stats'] ?? []),
            'trust' => array_values(config('kosar.storefront.trust', [])),
            'spots' => array_values($home['spots'] ?? []),
        ]);
    }

    public function save(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'hero.image' => ['nullable', 'string', 'max:500'],
            'hero.image_mobile' => ['nullable', 'string', 'max:500'],
            'hero.url' => ['nullable', 'string', 'max:500'],
            'hero.button' => ['nullable', 'string', 'max:120'],
            'hero.alt' => ['nullable', 'string', 'max:190'],

            'wide.image' => ['nullable', 'string', 'max:500'],
            'wide.image_mobile' => ['nullable', 'string', 'max:500'],
            'wide.title' => ['nullable', 'string', 'max:190'],
            'wide.kicker' => ['nullable', 'string', 'max:190'],
            'wide.button' => ['nullable', 'string', 'max:120'],
            'wide.url' => ['nullable', 'string', 'max:500'],
            'wide.alt' => ['nullable', 'string', 'max:190'],

            'story.story_title' => ['nullable', 'string', 'max:190'],
            'story.story_text' => ['nullable', 'string', 'max:2000'],
            'story.story_image' => ['nullable', 'string', 'max:500'],
            'story.story_image_alt' => ['nullable', 'string', 'max:190'],

            'promos' => ['nullable', 'array', 'max:8'],
            'promos.*.image' => ['nullable', 'string', 'max:500'],
            'promos.*.url' => ['nullable', 'string', 'max:500'],
            'promos.*.label' => ['nullable', 'string', 'max:120'],
            'promos.*.title' => ['nullable', 'string', 'max:190'],
            'promos.*.alt' => ['nullable', 'string', 'max:190'],

            'testimonials_heading' => ['nullable', 'string', 'max:190'],
            'testimonials_intro' => ['nullable', 'string', 'max:1000'],
            'testimonials' => ['nullable', 'array', 'max:12'],
            'testimonials.*.quote' => ['nullable', 'string', 'max:2000'],
            'testimonials.*.author' => ['nullable', 'string', 'max:190'],

            'stats' => ['nullable', 'array', 'max:6'],
            'stats.*.value' => ['nullable', 'string', 'max:40'],
            'stats.*.label' => ['nullable', 'string', 'max:120'],
            'stats.*.text' => ['nullable', 'string', 'max:1000'],

            'trust' => ['nullable', 'array', 'max:8'],
            'trust.*.title' => ['nullable', 'string', 'max:190'],
            'trust.*.text' => ['nullable', 'string', 'max:1000'],
            'trust.*.icon' => ['nullable', 'string', 'max:500'],
            'trust.*.icon_fallback' => ['nullable', 'string', 'max:500'],

            'spots' => ['nullable', 'array', 'max:6'],
            'spots.*.slug' => ['nullable', 'string', 'max:120'],
            'spots.*.title' => ['nullable', 'string', 'max:190'],
            'spots.*.text' => ['nullable', 'string', 'max:1000'],
            'spots.*.image' => ['nullable', 'string', 'max:500'],

            'ev_heading' => ['nullable', 'string', 'max:190'],
            'sanayi_heading' => ['nullable', 'string', 'max:190'],
            'remote_heading' => ['nullable', 'string', 'max:190'],
            'usp' => ['nullable', 'string', 'max:500'],
            'consult' => ['nullable', 'string', 'max:500'],
        ]);

        $hero = $this->normalizeAssoc($data['hero'] ?? []);
        $wide = $this->normalizeAssoc($data['wide'] ?? []);
        $story = $this->normalizeAssoc($data['story'] ?? []);

        $promos = $this->filterRows($data['promos'] ?? [], ['image'], [
            'image' => '',
            'url' => '',
            'label' => 'Detayları Gör',
            'title' => '',
            'alt' => '',
        ]);

        $testimonials = $this->filterRows($data['testimonials'] ?? [], ['quote'], [
            'quote' => '',
            'author' => '',
        ]);

        $stats = $this->filterRows($data['stats'] ?? [], ['value', 'label'], [
            'value' => '',
            'label' => '',
            'text' => '',
        ]);

        $trust = $this->filterRows($data['trust'] ?? [], ['title'], [
            'title' => '',
            'text' => '',
            'icon' => '',
            'icon_fallback' => '',
        ]);

        $spots = $this->filterRows($data['spots'] ?? [], ['title'], [
            'slug' => '',
            'title' => '',
            'text' => '',
            'image' => '',
        ]);

        $this->settings->set('storefront', 'home_hero_banner', $hero, 'json');
        $this->settings->set('storefront', 'home_hero_image', $hero['image'] ?? '');
        $this->settings->set('storefront', 'home_hero_url', $hero['url'] ?? '');
        $this->settings->set('storefront', 'home_hero_button', $hero['button'] ?? '');

        $this->settings->set('storefront', 'home_wide_banner', $wide, 'json');
        $this->settings->set('storefront', 'home_wide_image', $wide['image'] ?? '');
        $this->settings->set('storefront', 'home_wide_title', $wide['title'] ?? '');
        $this->settings->set('storefront', 'home_wide_url', $wide['url'] ?? '');

        $this->settings->set('storefront', 'home_story', $story, 'json');

        $this->settings->set('storefront', 'home_promo_banners', $promos, 'json');
        $this->settings->set('storefront', 'home_testimonials', $testimonials, 'json');
        $this->settings->set('storefront', 'home_stats', $stats, 'json');
        $this->settings->set('storefront', 'home_trust', $trust, 'json');
        $this->settings->set('storefront', 'home_spots', $spots, 'json');

        $this->settings->set('storefront', 'home_testimonials_heading', (string) ($data['testimonials_heading'] ?? ''));
        $this->settings->set('storefront', 'home_testimonials_intro', (string) ($data['testimonials_intro'] ?? ''));
        $this->settings->set('storefront', 'home_ev_heading', (string) ($data['ev_heading'] ?? ''));
        $this->settings->set('storefront', 'home_sanayi_heading', (string) ($data['sanayi_heading'] ?? ''));
        $this->settings->set('storefront', 'home_remote_heading', (string) ($data['remote_heading'] ?? ''));
        $this->settings->set('storefront', 'home_usp', (string) ($data['usp'] ?? ''));
        $this->settings->set('storefront', 'home_consult', (string) ($data['consult'] ?? ''));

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
