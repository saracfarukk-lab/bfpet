<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PostCategory;
use App\Models\PostTag;
use App\Support\Audit\ActivityLogger;
use App\Support\Content\SlugGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Blog kategorileri ve etiketleri. Ikisi de kisa formlardir; tek ekranda
 * listelenip satir icinde duzenlenir.
 */
class PostTaxonomyController extends Controller
{
    public function __construct(
        private readonly SlugGenerator $slugs,
        private readonly ActivityLogger $logger,
    ) {}

    public function index(): View
    {
        return view('admin.post-taxonomy.index', [
            'categories' => PostCategory::query()->withCount('posts')->orderBy('name')->get(),
            'tags' => PostTag::query()->withCount('posts')->orderBy('name')->get(),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9-]+$/', 'unique:post_categories,slug'],
            'description' => ['nullable', 'string', 'max:2000'],
        ], ['slug.regex' => 'Slug yalnızca küçük harf, rakam ve tire içerebilir.']);

        $category = PostCategory::query()->create([
            'name' => $data['name'],
            'slug' => $this->slugs->unique($data['slug'] ?? '' ?: $data['name'], PostCategory::class),
            'description' => $data['description'] ?? null,
        ]);

        $this->logger->log('post_category.created', "Blog kategorisi oluşturuldu: {$category->name}", $category);

        return back()->with('status', "{$category->name} eklendi.");
    }

    public function updateCategory(Request $request, PostCategory $category): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['required', 'string', 'max:255', 'regex:/^[a-z0-9-]+$/', Rule::unique('post_categories', 'slug')->ignore($category->id)],
            'description' => ['nullable', 'string', 'max:2000'],
        ], ['slug.regex' => 'Slug yalnızca küçük harf, rakam ve tire içerebilir.']);

        $category->update($data);

        $this->logger->log('post_category.updated', "Blog kategorisi güncellendi: {$category->name}", $category);

        return back()->with('status', "{$category->name} güncellendi.");
    }

    public function destroyCategory(PostCategory $category): RedirectResponse
    {
        $name = $category->name;
        $category->delete();

        $this->logger->log('post_category.deleted', "Blog kategorisi silindi: {$name}");

        return back()->with('status', "{$name} silindi.");
    }

    public function storeTag(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9-]+$/', 'unique:post_tags,slug'],
        ], ['slug.regex' => 'Slug yalnızca küçük harf, rakam ve tire içerebilir.']);

        $tag = PostTag::query()->create([
            'name' => $data['name'],
            'slug' => $this->slugs->unique($data['slug'] ?? '' ?: $data['name'], PostTag::class),
        ]);

        $this->logger->log('post_tag.created', "Blog etiketi oluşturuldu: {$tag->name}", $tag);

        return back()->with('status', "{$tag->name} eklendi.");
    }

    public function destroyTag(PostTag $tag): RedirectResponse
    {
        $name = $tag->name;
        $tag->delete();

        $this->logger->log('post_tag.deleted', "Blog etiketi silindi: {$name}");

        return back()->with('status', "{$name} silindi.");
    }
}
