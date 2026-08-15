<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Services\Seo\SeoRenderer;
use App\Support\Storefront\HomeCatalog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __construct(
        private readonly SeoRenderer $seo,
        private readonly HomeCatalog $home,
    ) {}

    public function __invoke(Request $request): View
    {
        $home = config('kosar.storefront.home');
        $evProducts = $this->home->productsInOrFeatured((string) $home['ev_category'], 8);
        $sanayiProducts = $this->home->productsIn((string) $home['sanayi_category'], 8);
        $pickedProducts = $this->home->productsByLegacyIds((array) ($home['picked_legacy_ids'] ?? []), 8);

        if ($pickedProducts->isEmpty()) {
            $pickedProducts = $this->home->productsIn((string) $home['remote_category'], 4);
        }

        return view('site.home', [
            'spots' => $this->home->spots(),
            'evProducts' => $evProducts,
            'sanayiProducts' => $sanayiProducts,
            'pickedProducts' => $pickedProducts,
            'seo' => $this->seo->home($request),
        ]);
    }
}
