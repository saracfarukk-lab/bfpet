<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Services\Seo\SitemapBuilder;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __construct(private readonly SitemapBuilder $sitemaps) {}

    public function index(): Response
    {
        return $this->xml($this->sitemaps->renderIndex($this->sitemaps->index()));
    }

    public function show(string $type): Response
    {
        $entries = match ($type) {
            'pages' => $this->sitemaps->pages(),
            'posts' => $this->sitemaps->posts(),
            'products' => $this->sitemaps->products(),
            'categories' => $this->sitemaps->categories(),
            'post-categories' => $this->sitemaps->postCategories(),
            'tags' => $this->sitemaps->tags(),
            default => abort(404),
        };

        return $this->xml($this->sitemaps->renderUrlset($entries));
    }

    private function xml(string $body): Response
    {
        return response($body, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
        ]);
    }
}
