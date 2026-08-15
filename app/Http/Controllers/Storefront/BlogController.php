<?php

declare(strict_types=1);

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\PostCategory;
use App\Services\Seo\SeoRenderer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function __construct(private readonly SeoRenderer $seo) {}

    public function index(Request $request): View|RedirectResponse
    {
        $page = max(1, $request->integer('page', 1));

        if ($page > 1) {
            return $this->redirectQueryPagination($request, '/blog/', $page);
        }

        return $this->render($request, 1);
    }

    public function page(Request $request, int $page): View
    {
        abort_if($page < 2, 404);

        $request->query->set('page', $page);

        return $this->render($request, $page);
    }

    public function category(Request $request, string $slug): View|RedirectResponse
    {
        $page = max(1, $request->integer('page', 1));

        if ($page > 1) {
            return $this->redirectQueryPagination($request, '/category/'.$slug.'/', $page);
        }

        return $this->categoryArchive($request, $slug, 1);
    }

    public function categoryPage(Request $request, string $slug, int $page): View
    {
        abort_if($page < 2, 404);

        $request->query->set('page', $page);

        return $this->categoryArchive($request, $slug, $page);
    }

    private function categoryArchive(Request $request, string $slug, int $page): View
    {
        $category = PostCategory::query()
            ->where('slug', $slug)
            ->with('seoMeta')
            ->firstOrFail();

        $posts = Post::query()
            ->published()
            ->whereHas('categories', fn ($query) => $query->whereKey($category->id))
            ->with(['featuredMedia', 'categories', 'tags'])
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate((int) config('kosar.storefront.posts_per_page'));

        abort_if($page > 1 && ($posts->total() === 0 || $page > $posts->lastPage()), 404);

        return view('site.blog-index', [
            'posts' => $posts,
            'heading' => $category->name,
            'paginationBase' => '/category/'.$category->slug.'/',
            'recentPosts' => $this->recentPosts(),
            'newsPosts' => $this->newsPosts(),
            'seo' => $this->seo->postCategory($category, $request, $page, $posts->lastPage()),
        ]);
    }

    private function render(Request $request, int $page): View
    {
        $posts = Post::query()
            ->published()
            ->with(['featuredMedia', 'categories', 'tags'])
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->paginate((int) config('kosar.storefront.posts_per_page'));

        if ($page > 1 && ($posts->total() === 0 || $page > $posts->lastPage())) {
            abort(404);
        }

        return view('site.blog-index', [
            'posts' => $posts,
            'heading' => 'Blog',
            'paginationBase' => '/blog/',
            'recentPosts' => $this->recentPosts(),
            'newsPosts' => $this->newsPosts(),
            'seo' => $this->seo->blog($request, $page, $posts->lastPage()),
        ]);
    }

    /**
     * @return \Illuminate\Support\Collection<int, Post>
     */
    private function recentPosts()
    {
        return Post::query()
            ->published()
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->limit(5)
            ->get(['id', 'title', 'slug', 'published_at']);
    }

    /**
     * @return \Illuminate\Support\Collection<int, Post>
     */
    private function newsPosts()
    {
        return Post::query()
            ->published()
            ->with('featuredMedia')
            ->orderByDesc('published_at')
            ->orderByDesc('id')
            ->skip(10)
            ->take(5)
            ->get();
    }

    private function redirectQueryPagination(Request $request, string $base, int $page): RedirectResponse
    {
        $target = $base.'page/'.$page.'/';
        $query = $request->except('page');

        if ($query !== []) {
            $target .= '?'.http_build_query($query);
        }

        return new RedirectResponse($target, 301);
    }
}
