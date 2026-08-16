<?php

declare(strict_types=1);

namespace App\Services\Seo;

use App\Models\Media;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductTag;
use App\Models\SeoMeta;
use App\Support\Settings\SettingsRepository;
use Illuminate\Http\Request;

class SeoRenderer
{
    public function __construct(
        private readonly CanonicalPolicy $canonicals,
        private readonly SchemaBuilder $schema,
        private readonly ProductFaqGenerator $faqs,
    ) {}

    public function home(?Request $request = null): SeoDocument
    {
        $request ??= request();
        $title = (string) (app(SettingsRepository::class)->get('seo', 'home_title')
            ?: config('kosar.seo.home.title')
            ?: config('kosar.site.organization_name'));
        $description = (string) (app(SettingsRepository::class)->get('seo', 'home_description')
            ?: config('kosar.seo.home.description')
            ?: config('kosar.storefront.footer_about'));

        return $this->make(
            title: $title,
            description: $description,
            canonical: CanonicalUrl::home(),
            robots: $this->hasNoindexQuery($request) ? 'noindex, follow' : $this->indexRobots(),
            ogType: 'website',
            graph: $this->schema->organizationAndWebsite(),
        );
    }

    public function product(Product $product): SeoDocument
    {
        $product->loadMissing(['seoMeta.ogImage', 'categories', 'media', 'brand']);

        $seo = $product->seo();
        $faq = $this->faqs->items($product);
        $crumbs = $this->productCrumbs($product);
        $og = $this->resolveOgImage($seo, $product->featuredImage());

        return $this->make(
            title: $this->title($seo->title, $product->name),
            description: $seo->description ?: $product->short_description,
            canonical: $this->canonicals->fromMeta($seo, $product->url()),
            robots: $this->robots($seo),
            ogType: 'product',
            ogTitle: $seo->og_title,
            ogDescription: $seo->og_description,
            ogImage: $og['url'],
            ogImageWidth: $og['width'],
            ogImageHeight: $og['height'],
            graph: $this->mergeSchema($this->schema->product($product, $faq, $crumbs), $seo),
            twitterCard: $this->twitterCard($seo),
        );
    }

    public function category(
        ProductCategory $category,
        Request $request,
        int $page = 1,
        int $lastPage = 1,
        iterable $products = [],
    ): SeoDocument {
        $category->loadMissing(['seoMeta', 'image']);
        $seo = $category->seo();
        $crumbs = $this->categoryCrumbs($category);
        $canonical = $page > 1
            ? CanonicalUrl::absolute($category->url().'page/'.$page.'/')
            : $this->canonicals->fromMeta($seo, $category->url());
        $og = $this->resolveOgImage($seo, $category->image);

        return $this->make(
            title: $this->paginatedTitle($this->title($seo->title, $category->displayHeading()), $page),
            description: $seo->description ?: $category->description,
            canonical: $canonical,
            robots: $this->robots($seo, $page > 1 || $this->hasNoindexQuery($request, ['page'])),
            ogType: 'website',
            ogTitle: $seo->og_title,
            ogDescription: $seo->og_description,
            ogImage: $og['url'],
            ogImageWidth: $og['width'],
            ogImageHeight: $og['height'],
            graph: $this->mergeSchema($this->schema->collection($category, $crumbs, $products), $seo),
            previousUrl: $this->paginationUrl($category->url(), $page - 1),
            nextUrl: $page < $lastPage ? $this->paginationUrl($category->url(), $page + 1) : null,
            twitterCard: $this->twitterCard($seo),
        );
    }

    public function tag(ProductTag $tag, Request $request, bool $emptyArchive = false): SeoDocument
    {
        $seo = $tag->seo();

        return $this->make(
            title: $this->title($seo->title, $tag->name),
            description: $seo->description ?: $tag->description,
            canonical: $this->canonicals->fromMeta($seo, $tag->url()),
            // Empty tag archives stay out of the index (soft-404 risk).
            // Non-empty, indexable tags are listed in sitemap-tags.xml.
            robots: $this->robots($seo, $emptyArchive || $this->hasNoindexQuery($request)),
            ogType: 'website',
            ogTitle: $seo->og_title,
            ogDescription: $seo->og_description,
            graph: $this->mergeSchema($this->schema->organizationAndWebsite(), $seo),
            twitterCard: $this->twitterCard($seo),
        );
    }

    public function post(Post $post): SeoDocument
    {
        $seo = $post->seo();
        $crumbs = [
            ['name' => 'Ana sayfa', 'url' => '/'],
            ['name' => 'Blog', 'url' => '/blog/'],
            ['name' => $seo->breadcrumb_title ?: $post->title, 'url' => $post->url()],
        ];
        $og = $this->resolveOgImage($seo, $post->featuredMedia);

        return $this->make(
            title: $this->title($seo->title, $post->title),
            description: $seo->description ?: $post->excerpt,
            canonical: $this->canonicals->forPost($post, $post->url()),
            robots: $this->robots($seo),
            ogType: 'article',
            ogTitle: $seo->og_title,
            ogDescription: $seo->og_description,
            ogImage: $og['url'],
            ogImageWidth: $og['width'],
            ogImageHeight: $og['height'],
            graph: $this->mergeSchema($this->schema->article($post, $crumbs), $seo),
            twitterCard: $this->twitterCard($seo),
        );
    }

    public function page(Page $page): SeoDocument
    {
        $seo = $page->seo();
        $faq = $this->faqFromHtml((string) $page->content);
        $crumbs = [
            ['name' => 'Ana sayfa', 'url' => '/'],
            ['name' => $seo->breadcrumb_title ?: $page->title, 'url' => $page->url()],
        ];
        $og = $this->resolveOgImage($seo, $page->featuredMedia);

        return $this->make(
            title: $this->title($seo->title, $page->title),
            description: $seo->description ?: $page->excerpt,
            canonical: $this->canonicals->forPage($page, $page->url()),
            robots: $this->robots($seo),
            ogType: 'website',
            ogTitle: $seo->og_title,
            ogDescription: $seo->og_description,
            ogImage: $og['url'],
            ogImageWidth: $og['width'],
            ogImageHeight: $og['height'],
            graph: $this->mergeSchema($this->schema->webPage($page, $crumbs, $faq), $seo),
            twitterCard: $this->twitterCard($seo),
        );
    }

    public function blog(Request $request, int $page = 1, int $lastPage = 1): SeoDocument
    {
        $base = '/blog/';

        return $this->make(
            title: $this->paginatedTitle(
                (string) config('kosar.seo.blog.title', $this->title(null, 'Blog')),
                $page,
            ),
            description: (string) config('kosar.seo.blog.description', 'Ürün seçimi, bakım ve havalandırma rehberleri.'),
            canonical: CanonicalUrl::absolute($page > 1 ? $base.'page/'.$page.'/' : $base),
            robots: $this->robots(null, $page > 1 || $this->hasNoindexQuery($request, ['page'])),
            ogType: 'website',
            graph: $this->schema->organizationAndWebsite(),
            previousUrl: $this->paginationUrl($base, $page - 1),
            nextUrl: $page < $lastPage ? $this->paginationUrl($base, $page + 1) : null,
        );
    }

    public function postCategory(
        PostCategory $category,
        Request $request,
        int $page = 1,
        int $lastPage = 1,
    ): SeoDocument {
        $seo = $category->seo();
        $base = '/category/'.$category->slug.'/';

        return $this->make(
            title: $this->paginatedTitle($this->title($seo->title, $category->name), $page),
            description: $seo->description ?: $category->description,
            canonical: $page > 1
                ? CanonicalUrl::absolute($base.'page/'.$page.'/')
                : $this->canonicals->fromMeta($seo, $base),
            robots: $this->robots($seo, $page > 1 || $this->hasNoindexQuery($request, ['page'])),
            ogType: 'website',
            ogTitle: $seo->og_title,
            ogDescription: $seo->og_description,
            graph: $this->schema->organizationAndWebsite(),
            previousUrl: $this->paginationUrl($base, $page - 1),
            nextUrl: $page < $lastPage ? $this->paginationUrl($base, $page + 1) : null,
        );
    }

    public function utility(string $title, string $path, string $robots = 'noindex, nofollow'): SeoDocument
    {
        return $this->make(
            title: $this->title(null, $title),
            description: null,
            canonical: CanonicalUrl::absolute($path),
            robots: $robots,
            ogType: 'website',
            graph: $this->schema->organizationAndWebsite(),
        );
    }

    /**
     * @param  list<array<string, mixed>>  $graph
     */
    private function make(
        string $title,
        ?string $description,
        string $canonical,
        string $robots,
        string $ogType,
        array $graph,
        ?string $ogTitle = null,
        ?string $ogDescription = null,
        ?string $ogImage = null,
        ?int $ogImageWidth = null,
        ?int $ogImageHeight = null,
        ?string $previousUrl = null,
        ?string $nextUrl = null,
        ?string $twitterCard = null,
    ): SeoDocument {
        if ($ogImage === null) {
            $default = $this->resolveOgImage(null, null, (string) config('kosar.seo.default_og_image'));
            $ogImage = $default['url'];
            $ogImageWidth = $default['width'];
            $ogImageHeight = $default['height'];
        }

        return new SeoDocument(
            title: $title,
            description: $description,
            canonical: $canonical,
            robots: $robots,
            ogTitle: $ogTitle ?: $title,
            ogDescription: $ogDescription ?: $description,
            ogImage: $ogImage,
            ogType: $ogType,
            graph: $graph,
            previousUrl: $previousUrl,
            nextUrl: $nextUrl,
            ogImageWidth: $ogImageWidth,
            ogImageHeight: $ogImageHeight,
            twitterCard: $twitterCard,
        );
    }

    private function twitterCard(?SeoMeta $seo): ?string
    {
        if (! $seo?->exists || blank($seo->twitter_card)) {
            return null;
        }

        $card = strtolower(trim((string) $seo->twitter_card));

        return in_array($card, ['summary', 'summary_large_image'], true) ? $card : null;
    }

    /**
     * schema_override replaces the graph when it yields sanitized nodes;
     * schema_additional appends. Invalid / empty payloads are ignored.
     *
     * @param  list<array<string, mixed>>  $graph
     * @return list<array<string, mixed>>
     */
    private function mergeSchema(array $graph, ?SeoMeta $seo): array
    {
        if (! $seo?->exists) {
            return $graph;
        }

        $override = $this->sanitizeSchemaNodes($seo->schema_override);
        if ($override !== []) {
            return $override;
        }

        foreach ($this->sanitizeSchemaNodes($seo->schema_additional) as $node) {
            $graph[] = $node;
        }

        return $graph;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function sanitizeSchemaNodes(mixed $payload): array
    {
        if (! is_array($payload) || $payload === []) {
            return [];
        }

        if (isset($payload['@graph']) && is_array($payload['@graph'])) {
            $payload = $payload['@graph'];
        } elseif (! array_is_list($payload) && isset($payload['@type'])) {
            $payload = [$payload];
        }

        if (! array_is_list($payload)) {
            return [];
        }

        $nodes = [];

        foreach ($payload as $node) {
            if (! is_array($node) || ! isset($node['@type']) || ! is_string($node['@type']) || $node['@type'] === '') {
                continue;
            }

            $nodes[] = $node;
        }

        return $nodes;
    }

    private function title(?string $custom, string $fallback): string
    {
        if (filled($custom)) {
            return (string) $custom;
        }

        $org = (string) config('kosar.site.organization_name');

        return $fallback.config('kosar.seo.title_separator').$org;
    }

    private function robots(?SeoMeta $seo, bool $forceNoindex = false): string
    {
        // Staging / yanlış host: tarama + link equity kapalı
        if ($this->forceNoindex()) {
            return 'noindex, nofollow';
        }

        // Filtre / sıralama query: sayfa noindex, iç linkler follow
        if ($forceNoindex) {
            return 'noindex, follow';
        }

        $directive = $seo?->exists ? $seo->robotsDirective() : $this->indexRobots();

        if (str_starts_with($directive, 'index') && ! str_contains($directive, 'max-snippet')) {
            return $directive.', max-snippet:-1, max-video-preview:-1, max-image-preview:large';
        }

        return $directive;
    }

    private function indexRobots(): string
    {
        if ($this->forceNoindex()) {
            return 'noindex, nofollow';
        }

        return (string) config(
            'kosar.seo.index_robots',
            'index, follow, max-snippet:-1, max-video-preview:-1, max-image-preview:large',
        );
    }

    /**
     * Staging veya cutover öncesi tarama engeli.
     * KOSAR_FORCE_NOINDEX=true veya (production’da) istek host’u canonical host’tan farklıysa.
     */
    private function forceNoindex(): bool
    {
        if ((bool) config('kosar.seo.force_noindex')) {
            return true;
        }

        // PHPUnit / local: canonical host ≠ localhost; host eşleşmesini atla
        if (app()->environment(['local', 'testing'])) {
            return false;
        }

        $requestHost = request()->getHost();
        $canonicalHost = parse_url(CanonicalUrl::host(), PHP_URL_HOST);

        if (! is_string($requestHost) || $requestHost === '' || ! is_string($canonicalHost) || $canonicalHost === '') {
            return false;
        }

        return strcasecmp($requestHost, $canonicalHost) !== 0;
    }

    /**
     * @return array{url: ?string, width: ?int, height: ?int}
     */
    private function resolveOgImage(?SeoMeta $seo, ?Media $fallbackMedia = null, ?string $fallbackUrl = null): array
    {
        if ($seo?->exists) {
            $seo->loadMissing('ogImage');
            $media = $seo->ogImage;

            if ($media !== null && filled($media->url())) {
                return $this->ogImagePayload((string) $media->url(), $media);
            }
        }

        if ($fallbackMedia !== null && filled($fallbackMedia->url())) {
            return $this->ogImagePayload((string) $fallbackMedia->url(), $fallbackMedia);
        }

        if ($fallbackUrl !== null && $fallbackUrl !== '') {
            return $this->ogImagePayload($fallbackUrl, null);
        }

        return ['url' => null, 'width' => null, 'height' => null];
    }

    /**
     * @return array{url: string, width: ?int, height: ?int}
     */
    private function ogImagePayload(string $url, ?Media $media): array
    {
        $absolute = str_starts_with($url, 'http') ? $url : CanonicalUrl::host().$url;
        $defaultPath = (string) config('kosar.seo.default_og_image');
        $isDefault = $url === $defaultPath
            || str_ends_with($absolute, $defaultPath)
            || $absolute === CanonicalUrl::host().$defaultPath;

        $width = $media?->width;
        $height = $media?->height;

        if (($width === null || $width < 1 || $height === null || $height < 1) && $isDefault) {
            $width = (int) config('kosar.seo.default_og_image_width');
            $height = (int) config('kosar.seo.default_og_image_height');
        }

        return [
            'url' => $absolute,
            'width' => ($width !== null && $width > 0) ? (int) $width : null,
            'height' => ($height !== null && $height > 0) ? (int) $height : null,
        ];
    }

    /**
     * @param  list<string>  $ignore
     */
    private function hasNoindexQuery(Request $request, array $ignore = []): bool
    {
        foreach (config('kosar.seo.noindex_query_keys') as $key) {
            if (in_array($key, $ignore, true)) {
                continue;
            }

            if ($request->filled($key)) {
                return true;
            }
        }

        return false;
    }

    private function paginationUrl(string $base, int $page): ?string
    {
        if ($page < 1) {
            return null;
        }

        return CanonicalUrl::absolute($page === 1 ? $base : $base.'page/'.$page.'/');
    }

    private function paginatedTitle(string $title, int $page): string
    {
        return $page > 1 ? $title.' – Sayfa '.$page : $title;
    }

    /**
     * @return list<array{name: string, url: string}>
     */
    private function productCrumbs(Product $product): array
    {
        $crumbs = [
            ['name' => 'Ana sayfa', 'url' => '/'],
            [
                'name' => 'Ürünler',
                'url' => (string) config('kosar.storefront.shop_url', '/urun-kategori/vantilator/'),
            ],
        ];

        // Vitrin breadcrumb ile aynı: en derin kategori yolu
        $category = $product->categories
            ->sortByDesc(fn (ProductCategory $node): int => strlen((string) $node->path))
            ->first();

        if ($category !== null) {
            foreach ($category->ancestorsAndSelf()->loadMissing('seoMeta') as $node) {
                $crumbs[] = [
                    'name' => $node->seo()?->breadcrumb_title ?: $node->name,
                    'url' => $node->url(),
                ];
            }
        }

        $crumbs[] = [
            'name' => $product->seo()->breadcrumb_title ?: $product->name,
            'url' => $product->url(),
        ];

        return $crumbs;
    }

    /**
     * @return list<array{name: string, url: string}>
     */
    private function categoryCrumbs(ProductCategory $category): array
    {
        $crumbs = [
            ['name' => 'Ana sayfa', 'url' => '/'],
        ];

        foreach ($category->ancestorsAndSelf()->loadMissing('seoMeta') as $node) {
            $crumbs[] = [
                'name' => $node->seo()?->breadcrumb_title ?: $node->name,
                'url' => $node->url(),
            ];
        }

        return $crumbs;
    }

    /**
     * @return list<array{question: string, answer: string}>
     */
    private function faqFromHtml(string $html): array
    {
        if (! preg_match_all(
            '#<details class="ko-faq-item"><summary>(.*?)</summary><div class="ko-faq-a">(.*?)</div></details>#s',
            $html,
            $matches,
            PREG_SET_ORDER,
        )) {
            return [];
        }

        $items = [];

        foreach ($matches as $match) {
            $items[] = [
                'question' => trim(strip_tags($match[1])),
                'answer' => trim(strip_tags($match[2])),
            ];
        }

        return $items;
    }
}
