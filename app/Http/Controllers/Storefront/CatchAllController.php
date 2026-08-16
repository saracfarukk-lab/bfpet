<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\Post;
use App\Models\UrlMap;
use App\Services\Seo\SeoRenderer;
use Illuminate\View\View;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class CatchAllController extends Controller
{
    public function __construct(private readonly SeoRenderer $seo) {}

    public function __invoke(string $path): View
    {
        $map = UrlMap::resolve('/'.$path);

        if ($map === null || $map->routable === null) {
            throw new NotFoundHttpException;
        }

        $routable = $map->routable;

        if ($routable instanceof Page) {
            if (! $this->pageIsPublic($routable)) {
                throw new NotFoundHttpException;
            }

            $routable->load(['featuredMedia', 'seoMeta.ogImage']);

            $isContact = config('kosar.contact.enabled')
                && $routable->slug === config('kosar.contact.page_slug');

            return view($isContact ? 'site.contact' : 'site.page', [
                'page' => $routable,
                'seo' => $this->seo->page($routable),
            ]);
        }

        if ($routable instanceof Post) {
            if (! $this->postIsPublic($routable)) {
                throw new NotFoundHttpException;
            }

            $routable->load(['featuredMedia', 'categories', 'tags', 'author', 'seoMeta.ogImage']);

            return view('site.post', [
                'post' => $routable,
                'related' => $this->relatedPosts($routable),
                'seo' => $this->seo->post($routable),
            ]);
        }

        throw new NotFoundHttpException;
    }

    private function pageIsPublic(Page $page): bool
    {
        if ($page->status->isPubliclyVisible() === false) {
            return false;
        }

        return $page->published_at === null || $page->published_at->lte(now());
    }

    private function postIsPublic(Post $post): bool
    {
        if ($post->status->isPubliclyVisible() === false) {
            return false;
        }

        return $post->published_at === null || $post->published_at->lte(now());
    }

    /**
     * @return \Illuminate\Support\Collection<int, Post>
     */
    private function relatedPosts(Post $post)
    {
        $categoryIds = $post->categories->pluck('id');

        return Post::query()
            ->published()
            ->with('featuredMedia')
            ->whereKeyNot($post->id)
            ->when(
                $categoryIds->isNotEmpty(),
                fn ($query) => $query->whereHas(
                    'categories',
                    fn ($inner) => $inner->whereIn('post_categories.id', $categoryIds),
                ),
            )
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(3)
            ->get();
    }
}
