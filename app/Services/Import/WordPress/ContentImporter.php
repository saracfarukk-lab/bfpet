<?php

declare(strict_types=1);

namespace App\Services\Import\WordPress;

use App\Enums\ContentStatus;
use App\Models\Media;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\PostTag;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\Redirect;
use App\Models\UrlMap;
use App\Support\Settings\SettingsRepository;
use Illuminate\Support\Str;

class ContentImporter
{
    /** @var array<int, int> */
    private array $pageMap = [];

    /** @var array<int, int> */
    private array $postMap = [];

    /** @var array<int, int> */
    private array $postCategoryMap = [];

    /** @var array<int, int> */
    private array $postTagMap = [];

    public function __construct(
        private readonly ContentRewriter $rewrite,
        private readonly RankMathMapper $rankMath,
        private readonly SettingsRepository $settings,
    ) {}

    /**
     * @param  array<int, int>  $mediaMap
     */
    public function import(WordPressDump $dump, ImportReport $report, array $mediaMap): void
    {
        $this->importPostTaxonomy($dump, $report);
        $this->importPages($dump, $report, $mediaMap);
        $this->importPosts($dump, $report, $mediaMap);
        $this->importRankMathRedirects($dump, $report);
        $this->importMenus($dump, $report);
        $this->importHomepageSeo($dump, $report);
        $this->importThemeChrome($dump, $report, $mediaMap);
    }

    private function importPostTaxonomy(WordPressDump $dump, ImportReport $report): void
    {
        foreach ($dump->termsOf('category') as $term) {
            if ($term['slug'] === 'uncategorized') {
                continue;
            }

            $category = PostCategory::query()->where('slug', $term['slug'])->first()
                ?? PostCategory::query()->where('legacy_term_id', $term['term_id'])->first();

            $payload = [
                'name' => $term['name'],
                'slug' => $term['slug'],
                'description' => $this->rewrite->html($term['description'] ?: null),
            ];

            if ($category === null) {
                $payload['legacy_term_id'] = $term['term_id'];
                $category = PostCategory::query()->create($payload);
                $report->bump('post_categories');
            } else {
                if ($category->legacy_term_id === null) {
                    $payload['legacy_term_id'] = $term['term_id'];
                }

                $category->update($payload);
                $report->bump('post_categories', 'updated');
            }

            $this->postCategoryMap[(int) $term['term_id']] = $category->id;
        }

        foreach ($dump->termsOf('post_tag') as $term) {
            $tag = PostTag::query()->where('slug', $term['slug'])->first()
                ?? PostTag::query()->where('legacy_term_id', $term['term_id'])->first();

            $payload = [
                'name' => $term['name'],
                'slug' => $term['slug'],
            ];

            if ($tag === null) {
                $payload['legacy_term_id'] = $term['term_id'];
                $tag = PostTag::query()->create($payload);
                $report->bump('post_tags');
            } else {
                if ($tag->legacy_term_id === null) {
                    $payload['legacy_term_id'] = $term['term_id'];
                }

                $tag->update($payload);
                $report->bump('post_tags', 'updated');
            }

            $this->postTagMap[(int) $term['term_id']] = $tag->id;
        }
    }

    /**
     * @param  array<int, int>  $mediaMap
     */
    private function importPages(WordPressDump $dump, ImportReport $report, array $mediaMap): void
    {
        $skip = (array) config('kosar.import.skip_page_slugs', []);
        $pending = $dump->postsOf('page', ['publish', 'draft', 'private', 'future']);
        $guard = 0;

        while ($pending !== [] && $guard++ < 20) {
            $next = [];

            foreach ($pending as $post) {
                $slug = (string) $post['post_name'];

                if (in_array($slug, $skip, true)) {
                    $this->importSkippedPageRedirect($slug, $report);
                    $report->bump('pages', 'skipped');

                    continue;
                }

                $parentWp = (int) ($post['post_parent'] ?? 0);
                $parentId = null;

                if ($parentWp > 0) {
                    if (! isset($this->pageMap[$parentWp])) {
                        $parent = $dump->post($parentWp);

                        if ($parent && in_array($parent['post_name'] ?? '', $skip, true)) {
                            $parentId = null;
                        } else {
                            $next[] = $post;

                            continue;
                        }
                    } else {
                        $parentId = $this->pageMap[$parentWp];
                    }
                }

                $this->persistImportedPage($dump, $report, $mediaMap, $post, $parentId);
            }

            $pending = $next;
        }

        foreach ($pending as $post) {
            $slug = (string) $post['post_name'];

            if (in_array($slug, $skip, true)) {
                $this->importSkippedPageRedirect($slug, $report);
                $report->bump('pages', 'skipped');

                continue;
            }

            $this->persistImportedPage($dump, $report, $mediaMap, $post, null);
        }
    }

    /**
     * WooCommerce / native Laravel sayfalari CMS olarak kopyalanmaz;
     * eski WP slug'i farkli bir yola gidiyorsa 301 yazilir (aynı path'e döngü yok).
     */
    private function importSkippedPageRedirect(string $slug, ImportReport $report): void
    {
        $target = (string) (config('kosar.import.skip_page_targets.'.$slug) ?? '');

        if ($target === '') {
            return;
        }

        $from = UrlMap::normalize($slug);
        $to = UrlMap::normalize($target);

        if ($from === $to) {
            return;
        }

        Redirect::query()->updateOrCreate(
            ['source_path' => $from, 'is_regex' => false],
            [
                'target_path' => $to,
                'status_code' => 301,
                'is_active' => true,
                'source' => 'wordpress-skip-page',
            ],
        );
        $report->bump('redirects');
    }

    /**
     * @param  array<string, mixed>  $post
     * @param  array<int, int>  $mediaMap
     */
    private function persistImportedPage(
        WordPressDump $dump,
        ImportReport $report,
        array $mediaMap,
        array $post,
        ?int $parentId,
    ): void {
        $id = (int) $post['ID'];
        $title = html_entity_decode((string) $post['post_title'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $slug = WordPressDump::slug((string) $post['post_name'], $title, $id);
        $page = $this->upsertPage($id, $slug, [
            'parent_id' => $parentId,
            'title' => $title,
            'content' => $this->rewrite->html($post['post_content'] ?: null),
            'excerpt' => $this->rewrite->html($post['post_excerpt'] ?: null),
            'status' => ContentStatus::fromLegacy((string) $post['post_status']),
            'featured_media_id' => $mediaMap[(int) ($dump->meta($id, '_thumbnail_id') ?: 0)] ?? null,
            'position' => (int) ($post['menu_order'] ?? 0),
            'published_at' => WordPressDump::datetime($post['post_date_gmt'] ?? null),
        ]);

        $this->rankMath->apply($page, $dump->allMeta($id));
        $this->pageMap[$id] = $page->id;
        $report->bump('pages', $page->wasRecentlyCreated ? 'created' : 'updated');
    }

    /**
     * @param  array<int, int>  $mediaMap
     */
    private function importPosts(WordPressDump $dump, ImportReport $report, array $mediaMap): void
    {
        foreach ($dump->postsOf('post', ['publish', 'draft', 'private', 'future']) as $post) {
            $id = (int) $post['ID'];
            $title = html_entity_decode((string) $post['post_title'], ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $row = $this->upsertPost($id, WordPressDump::slug((string) $post['post_name'], $title, $id), [
                'title' => $title,
                'content' => $this->rewrite->html($post['post_content'] ?: null),
                'excerpt' => $this->rewrite->html($post['post_excerpt'] ?: null),
                'status' => ContentStatus::fromLegacy((string) $post['post_status']),
                'featured_media_id' => $mediaMap[(int) ($dump->meta($id, '_thumbnail_id') ?: 0)] ?? null,
                'author_name' => (string) config('kosar.site.organization_name'),
                'published_at' => WordPressDump::datetime($post['post_date_gmt'] ?? null),
            ]);

            $row->categories()->sync(
                collect($dump->objectTerms($id, 'category'))
                    ->map(fn (array $term): ?int => $this->postCategoryMap[(int) $term['term_id']] ?? null)
                    ->filter()
                    ->all()
            );
            $row->tags()->sync(
                collect($dump->objectTerms($id, 'post_tag'))
                    ->map(fn (array $term): ?int => $this->postTagMap[(int) $term['term_id']] ?? null)
                    ->filter()
                    ->all()
            );

            $this->rankMath->apply($row, $dump->allMeta($id));
            $this->postMap[$id] = $row->id;
            $report->bump('posts', $row->wasRecentlyCreated ? 'created' : 'updated');
        }
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function upsertPost(int $legacyId, string $slug, array $payload): Post
    {
        return $this->upsertBySlug(Post::class, $legacyId, $slug, $payload);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function upsertPage(int $legacyId, string $slug, array $payload): Page
    {
        return $this->upsertBySlug(Page::class, $legacyId, $slug, $payload);
    }

    /**
     * @template TModel of Post|Page
     *
     * @param  class-string<TModel>  $model
     * @param  array<string, mixed>  $payload
     * @return TModel
     */
    private function upsertBySlug(string $model, int $legacyId, string $slug, array $payload): Post|Page
    {
        $payload['slug'] = $slug;
        $payload['legacy_wp_id'] = $legacyId;

        $bySlug = $model::query()->where('slug', $slug)->first();
        $byId = $model::query()->where('legacy_wp_id', $legacyId)->first();

        if ($bySlug !== null && $byId !== null && $bySlug->id !== $byId->id) {
            $byId->forceFill([
                'legacy_wp_id' => null,
                'status' => ContentStatus::Draft,
            ])->save();
            $bySlug->update($payload);

            return $bySlug;
        }

        if ($bySlug !== null) {
            $bySlug->update($payload);

            return $bySlug;
        }

        if ($byId !== null) {
            $byId->update($payload);

            return $byId;
        }

        return $model::query()->create($payload);
    }

    private function importRankMathRedirects(WordPressDump $dump, ImportReport $report): void
    {
        foreach ($dump->redirections as $row) {
            $sources = WordPressDump::maybeUnserialize($row['sources'] ?? []);

            if (! is_array($sources) || ($row['status'] ?? '') !== 'active') {
                continue;
            }

            foreach ($sources as $source) {
                $pattern = (string) ($source['pattern'] ?? '');

                if ($pattern === '') {
                    continue;
                }

                $from = UrlMap::normalize($pattern);
                $to = UrlMap::normalize($this->rewrite->html((string) ($row['url_to'] ?? '/')));

                Redirect::query()->updateOrCreate(
                    ['source_path' => $from, 'is_regex' => false],
                    [
                        'target_path' => $to,
                        'status_code' => (int) ($row['header_code'] ?? 301),
                        'is_active' => true,
                        'source' => 'rank-math',
                    ],
                );
                $report->bump('redirects');
            }
        }
    }

    private function importMenus(WordPressDump $dump, ImportReport $report): void
    {
        $locations = $this->resolvedLocations($dump);

        foreach ($locations as $laravelLocation => $menuTermId) {
            $term = $dump->terms[$menuTermId] ?? null;
            $menu = Menu::query()->updateOrCreate(
                ['location' => $laravelLocation],
                ['name' => $term['name'] ?? Str::title($laravelLocation)],
            );
            $menu->items()->delete();

            $items = [];
            foreach ($dump->termRelationships as $rel) {
                $tt = $dump->termTaxonomies[(int) $rel['term_taxonomy_id']] ?? null;

                if (! $tt || ($tt['taxonomy'] ?? '') !== 'nav_menu' || (int) $tt['term_id'] !== $menuTermId) {
                    continue;
                }

                $post = $dump->post((int) $rel['object_id']);

                if ($post === null || ($post['post_type'] ?? '') !== 'nav_menu_item') {
                    continue;
                }

                $items[] = $post;
            }

            usort($items, fn (array $a, array $b): int => ((int) $a['menu_order']) <=> ((int) $b['menu_order']));

            $local = [];

            foreach ($items as $post) {
                $id = (int) $post['ID'];
                $meta = $dump->allMeta($id);
                $object = $meta['_menu_item_object'] ?? '';
                $objectId = (int) ($meta['_menu_item_object_id'] ?? 0);
                $parentWp = (int) ($meta['_menu_item_menu_item_parent'] ?? 0);

                [$linkableType, $linkableId, $url] = $this->resolveLink($dump, $object, $objectId, $meta['_menu_item_url'] ?? '');

                $item = MenuItem::query()->create([
                    'menu_id' => $menu->id,
                    'parent_id' => $local[$parentWp] ?? null,
                    'label' => $post['post_title'] ?: $this->fallbackLabel($dump, $object, $objectId),
                    'url' => $url,
                    'linkable_type' => $linkableType,
                    'linkable_id' => $linkableId,
                    'target' => ($meta['_menu_item_target'] ?? '') === '_blank' ? '_blank' : '_self',
                    'position' => (int) ($post['menu_order'] ?? 0),
                ]);
                $local[$id] = $item->id;
                $report->bump('menu_items');
            }

            $report->bump('menus', $menu->wasRecentlyCreated ? 'created' : 'updated');
        }
    }

    /**
     * @return array<string, int>
     */
    private function resolvedLocations(WordPressDump $dump): array
    {
        $wpLocations = [];

        foreach ($dump->options as $value) {
            if (is_array($value) && isset($value['nav_menu_locations']) && is_array($value['nav_menu_locations'])) {
                foreach ($value['nav_menu_locations'] as $key => $termId) {
                    if ((int) $termId > 0) {
                        $wpLocations[(string) $key] = (int) $termId;
                    }
                }
            }
        }

        $map = [];

        foreach ((array) config('kosar.import.menu_locations', []) as $laravel => $candidates) {
            foreach ($candidates as $candidate) {
                if (isset($wpLocations[$candidate])) {
                    $map[$laravel] = $wpLocations[$candidate];

                    break;
                }

                foreach ($dump->termsOf('nav_menu') as $term) {
                    if ($term['slug'] === $candidate) {
                        $map[$laravel] = (int) $term['term_id'];

                        break 2;
                    }
                }
            }
        }

        return $map;
    }

    /**
     * @return array{0: ?string, 1: ?int, 2: string}
     */
    private function resolveLink(WordPressDump $dump, string $object, int $objectId, string $url): array
    {
        $url = $this->rewrite->html($url) ?: '/';

        if ($object === 'page') {
            if (isset($this->pageMap[$objectId])) {
                return [Page::class, $this->pageMap[$objectId], $url];
            }

            $slug = $this->wpPostSlug($dump, $objectId);
            $target = (string) (config('kosar.import.skip_page_targets.'.$slug) ?? '');

            return [null, null, $target !== '' ? $target : ($url !== '' ? $url : '/')];
        }

        return match ($object) {
            'post' => [Post::class, $this->postMap[$objectId] ?? null, $url],
            'product' => [Product::class, Product::query()->where('legacy_wp_id', $objectId)->value('id'), $url],
            'product_cat' => [ProductCategory::class, ProductCategory::query()->where('legacy_term_id', $objectId)->value('id'), $url],
            default => [null, null, $url === '' ? '/' : $url],
        };
    }

    private function fallbackLabel(WordPressDump $dump, string $object, int $objectId): string
    {
        if ($object === 'page') {
            $page = Page::query()->find($this->pageMap[$objectId] ?? 0);

            if ($page?->title) {
                return $page->title;
            }

            $post = $dump->post($objectId);

            return filled($post['post_title'] ?? null) ? (string) $post['post_title'] : $this->skippedPageLabel($this->wpPostSlug($dump, $objectId));
        }

        if ($object === 'product_cat') {
            return (string) (ProductCategory::query()->where('legacy_term_id', $objectId)->value('name') ?? 'Kategori');
        }

        $post = $dump->post($objectId);

        return filled($post['post_title'] ?? null) ? (string) $post['post_title'] : 'Bağlantı';
    }

    private function skippedPageLabel(string $slug): string
    {
        return match ($slug) {
            'blog' => 'Blog',
            'anasayfa' => 'Anasayfa',
            'magaza' => 'Mağaza',
            'favorilerim' => 'Favorilerim',
            'karsilastirma' => 'Karşılaştırma',
            'sepet' => 'Sepet',
            'odeme' => 'Ödeme',
            'hesabim' => 'Hesabım',
            default => 'Bağlantı',
        };
    }

    private function wpPostSlug(WordPressDump $dump, int $objectId): string
    {
        $post = $dump->post($objectId);

        if ($post === null) {
            return '';
        }

        return WordPressDump::slug((string) $post['post_name'], (string) ($post['post_title'] ?? ''), $objectId);
    }

    private function importHomepageSeo(WordPressDump $dump, ImportReport $report): void
    {
        $frontId = (int) ($dump->options['page_on_front'] ?? 0);

        if ($frontId < 1) {
            return;
        }

        $meta = $dump->allMeta($frontId);
        $title = trim((string) ($meta['rank_math_title'] ?? ''));
        $description = trim((string) ($meta['rank_math_description'] ?? ''));

        if ($title !== '') {
            $this->settings->set('seo', 'home_title', $title);
        }

        if ($description !== '') {
            $this->settings->set('seo', 'home_description', $description);
        }

        if ($title !== '' || $description !== '') {
            $report->bump('homepage_seo');
        }
    }

    /**
     * @param  array<int, int>  $mediaMap
     */
    private function importThemeChrome(WordPressDump $dump, ImportReport $report, array $mediaMap): void
    {
        $mods = [];

        foreach ($dump->options as $name => $value) {
            if (str_starts_with((string) $name, 'theme_mods_fynode') && is_array($value)) {
                $mods = $value;
                break;
            }
        }

        if ($mods === []) {
            return;
        }

        $wrote = false;
        $logoId = (int) ($mods['fynode_logo'] ?? 0);

        if ($logoId > 0 && isset($mediaMap[$logoId])) {
            $media = Media::query()->find($mediaMap[$logoId]);
            $relative = $media?->legacy_path ?: $media?->path;
            $absolute = $relative ? public_path('wp-content/uploads/'.ltrim((string) $relative, '/')) : null;

            if ($media !== null && $absolute !== null && is_file($absolute)) {
                $this->settings->set('storefront', 'logo_url', $media->url());
                $wrote = true;
            }
        }

        $urls = [];

        foreach ((array) ($mods['fynode_footer_payment_repeater'] ?? []) as $row) {
            if (! is_array($row)) {
                continue;
            }

            $path = $this->rewrite->uploadsPath((string) ($row['payment_image'] ?? ''));

            if ($path === null) {
                continue;
            }

            if (is_file(public_path('wp-content/uploads/'.$path))) {
                $urls[] = '/wp-content/uploads/'.$path;
            }
        }

        if ($urls !== []) {
            $this->settings->set('storefront', 'payment_icons', $urls, 'json');
            $wrote = true;
        }

        if ($wrote) {
            $report->bump('theme_chrome');
        }
    }
}
