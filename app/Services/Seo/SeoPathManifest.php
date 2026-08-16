<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Enums\ContentStatus;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\ProductCategory;
use App\Models\Redirect;
use App\Models\UrlMap;
use App\Support\Storefront\ProductQuery;
use InvalidArgumentException;

class SeoPathManifest
{
    public function __construct(
        private readonly StorefrontCrawler $crawler,
        private readonly SitemapBuilder $sitemaps,
    ) {}

    /**
     * @return list<string>
     */
    public function paths(?string $pathFile = null): array
    {
        $paths = $this->crawler->paths();

        foreach ([
            $this->sitemaps->pages(),
            $this->sitemaps->posts(),
            $this->sitemaps->products(),
            $this->sitemaps->categories(),
            $this->sitemaps->postCategories(),
            $this->sitemaps->tags(),
        ] as $entries) {
            foreach ($entries as $entry) {
                $paths[] = $entry['loc'];
            }
        }

        foreach (Post::query()->where('status', ContentStatus::Published)->cursor() as $post) {
            $paths[] = $post->url();
        }

        foreach (Redirect::query()->active()->where('is_regex', false)->get() as $redirect) {
            $paths[] = (string) $redirect->source_path;

            if ($redirect->target_path !== null) {
                $paths[] = (string) $redirect->target_path;
            }
        }

        array_push($paths, ...$this->paginationPaths());

        if ($pathFile !== null) {
            if (! is_file($pathFile) || ! is_readable($pathFile)) {
                throw new InvalidArgumentException("Path file is not readable: {$pathFile}");
            }

            foreach (file($pathFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $path) {
                $path = trim($path);

                if ($path !== '' && ! str_starts_with($path, '#')) {
                    $paths[] = $path;
                }
            }
        }

        $paths = array_map(fn (string $path): string => $this->normalize($path), $paths);
        $paths = array_values(array_unique($paths));
        sort($paths, SORT_STRING);

        return $paths;
    }

    /**
     * @return list<string>
     */
    private function paginationPaths(): array
    {
        $paths = [];
        $postPerPage = max(1, (int) config('kosar.storefront.posts_per_page'));
        $productPerPage = max(1, (int) config('kosar.storefront.products_per_page'));

        $this->appendPages($paths, '/blog/', Post::query()->published()->count(), $postPerPage);

        foreach (PostCategory::query()->orderBy('id')->get() as $category) {
            $count = $category->posts()->published()->count();
            $this->appendPages($paths, '/category/'.$category->slug.'/', $count, $postPerPage);
        }

        foreach (ProductCategory::query()->where('is_visible', true)->orderBy('id')->get() as $category) {
            $categoryIds = ProductCategory::query()
                ->where('path', $category->path)
                ->orWhere('path', 'like', $category->path.'/%')
                ->pluck('id');
            $count = ProductQuery::visible()
                ->whereHas('categories', fn ($query) => $query->whereIn('product_categories.id', $categoryIds))
                ->count();

            $this->appendPages($paths, $category->url(), $count, $productPerPage);
        }

        return $paths;
    }

    /**
     * @param  list<string>  $paths
     */
    private function appendPages(array &$paths, string $base, int $count, int $perPage): void
    {
        $lastPage = (int) ceil($count / $perPage);

        for ($page = 2; $page <= $lastPage; $page++) {
            $paths[] = rtrim($base, '/').'/page/'.$page.'/';
        }
    }

    private function normalize(string $value): string
    {
        $path = parse_url($value, PHP_URL_PATH);

        if (! is_string($path) || $path === '') {
            $path = '/';
        }

        $query = parse_url($value, PHP_URL_QUERY);
        $normalized = UrlMap::normalize($path);

        return is_string($query) && $query !== '' ? $normalized.'?'.$query : $normalized;
    }
}
