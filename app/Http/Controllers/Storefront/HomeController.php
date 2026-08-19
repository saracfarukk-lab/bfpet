<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Services\Seo\SeoRenderer;
use App\Support\Settings\SettingsRepository;
use App\Support\Storefront\B2cCatalog;
use App\Support\Storefront\HomeCatalog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(
        private readonly SeoRenderer $seo,
        private readonly HomeCatalog $home,
        private readonly B2cCatalog $b2c,
        private readonly SettingsRepository $settings,
    ) {}

    public function __invoke(Request $request): View
    {
        return view('site.home', [
            'heroHeading' => $this->settings->get('storefront', 'home_hero_heading') ?: null,
            'heroText' => $this->settings->get('storefront', 'home_hero_text') ?: null,
            'heroImage' => $this->settings->get('storefront', 'home_hero_image') ?: null,
            'pawEnabled' => (bool) $this->settings->get('storefront', 'home_paw_enabled', true),
            'lupoxProducts' => $this->b2c->brandRail('lupox', 8),
            'mynxProducts' => $this->b2c->brandRail('mynx', 8),
            'newProducts' => $this->b2c->arrivals(8),
            'bestsellerProducts' => $this->b2c->bestsellers(8),
            'saleProducts' => $this->b2c->onSale(8),
            'featuredCategories' => $this->b2c->featuredCategories(),
            'lupoxUrl' => $this->b2c->brandUrl('lupox'),
            'mynxUrl' => $this->b2c->brandUrl('mynx'),
            'guidePosts' => $this->home->posts(3),
            'seo' => $this->seo->home($request),
        ]);
    }
}
