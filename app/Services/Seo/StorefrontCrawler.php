<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Enums\ContentStatus;
use App\Enums\ProductStatus;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Redirect;
use App\Models\UrlMap;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Foundation\Vite;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite as ViteFacade;
use Illuminate\Support\HtmlString;
use Throwable;

class StorefrontCrawler
{
    /**
     * @return list<array{path: string, status: int, h1: int, canonical_ok: bool, issues: list<string>}>
     */
    public function crawl(): array
    {
        $this->withoutViteAssets();

        $kernel = app(Kernel::class);
        $host = CanonicalUrl::host();
        $rows = [];

        foreach ($this->paths() as $path) {
            $request = Request::create($path, 'GET');

            try {
                $response = $kernel->handle($request);
                $html = (string) $response->getContent();
                $status = $response->getStatusCode();
                $kernel->terminate($request, $response);
            } catch (Throwable $exception) {
                $rows[] = [
                    'path' => $path,
                    'status' => 500,
                    'h1' => 0,
                    'canonical_ok' => false,
                    'issues' => ['istisna: '.$exception->getMessage()],
                ];

                continue;
            }

            $h1 = substr_count(strtolower($html), '<h1');
            $canonicalOk = str_contains($html, 'rel="canonical"') && str_contains($html, $host);
            $issues = [];

            if ($status !== 200) {
                $issues[] = "HTTP {$status}";
            }

            if ($h1 !== 1) {
                $issues[] = "H1 sayısı {$h1}";
            }

            if (! $canonicalOk) {
                $issues[] = 'canonical host eksik';
            }

            $rows[] = [
                'path' => $path,
                'status' => $status,
                'h1' => $h1,
                'canonical_ok' => $canonicalOk,
                'issues' => $issues,
            ];
        }

        return $rows;
    }

    /**
     * @return list<string>
     */
    public function paths(): array
    {
        $paths = ['/'];

        foreach (Product::query()->where('status', ProductStatus::Published)->get() as $product) {
            $paths[] = $product->url();
        }

        foreach (ProductCategory::query()->where('is_visible', true)->get() as $category) {
            $paths[] = $category->url();
        }

        foreach (Page::query()->where('status', ContentStatus::Published)->get() as $page) {
            $paths[] = $page->url();
        }

        foreach (Post::query()->where('status', ContentStatus::Published)->limit(20)->get() as $post) {
            $paths[] = $post->url();
        }

        $redirected = Redirect::query()
            ->active()
            ->where('is_regex', false)
            ->pluck('source_path')
            ->map(fn (string $path): string => UrlMap::normalize($path))
            ->all();

        return array_values(array_unique(array_filter(
            $paths,
            fn (string $path): bool => ! in_array($path, $redirected, true),
        )));
    }

    private function withoutViteAssets(): void
    {
        ViteFacade::clearResolvedInstance();

        app()->instance(Vite::class, new class extends Vite
        {
            public function __invoke($entrypoints, $buildDirectory = null)
            {
                return new HtmlString('');
            }

            public function __call($method, $parameters)
            {
                return '';
            }

            public function __toString()
            {
                return '';
            }

            public function asset($asset, $buildDirectory = null)
            {
                return '';
            }
        });
    }
}
