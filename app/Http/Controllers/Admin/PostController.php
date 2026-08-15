<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\Post;
use App\Models\PostCategory;
use App\Models\PostTag;
use App\Models\UrlMap;
use App\Services\Seo\RedirectWriter;
use App\Services\Seo\SeoMetaWriter;
use App\Support\Audit\ActivityLogger;
use App\Support\Content\SlugGenerator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator as ValidatorFactory;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Illuminate\View\View;

class PostController extends Controller
{
    /** Ortalama okuma hizi; "x dk okuma" rozetinde kullanilir. */
    private const WORDS_PER_MINUTE = 200;

    public function __construct(
        private readonly SlugGenerator $slugs,
        private readonly SeoMetaWriter $seo,
        private readonly ActivityLogger $logger,
        private readonly RedirectWriter $redirects,
    ) {}

    public function index(Request $request): View
    {
        return view('admin.posts.index', [
            'posts' => Post::query()
                ->with('categories')
                ->when($request->string('q')->value(), fn (Builder $q, string $term) => $q->where('title', 'like', "%{$term}%"))
                ->when($request->filled('status'), fn (Builder $q) => $q->where('status', $request->string('status')))
                ->when($request->filled('category'), fn (Builder $q) => $q->whereHas(
                    'categories',
                    fn (Builder $c) => $c->whereKey($request->integer('category')),
                ))
                ->orderByDesc('published_at')
                ->orderByDesc('id')
                ->paginate(25)
                ->withQueryString(),
            'categories' => PostCategory::query()->orderBy('name')->get(),
            'statuses' => ContentStatus::cases(),
        ]);
    }

    public function create(): View
    {
        return view('admin.posts.create', $this->formData(new Post));
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $post = Post::query()->create($this->attributes($data));
        $this->syncTaxonomy($post, $data);
        $this->seo->save($post, $data['seo'] ?? []);

        $this->logger->log('post.created', "Blog yazısı oluşturuldu: {$post->title}", $post);

        return redirect()->route('admin.posts.edit', $post)->with('status', "{$post->title} oluşturuldu.");
    }

    public function edit(Post $post): View
    {
        return view('admin.posts.edit', $this->formData($post->load(['categories', 'tags', 'seoMeta'])));
    }

    public function update(Request $request, Post $post): RedirectResponse
    {
        $data = $this->validated($request, $post);
        $previousSlug = $post->slug;

        $post->update($this->attributes($data, $post));
        $this->syncTaxonomy($post, $data);
        $this->seo->save($post, $data['seo'] ?? []);

        $this->logger->log(
            'post.updated',
            "Blog yazısı güncellendi: {$post->title}",
            $post,
            $previousSlug !== $post->slug ? ['previous_slug' => $previousSlug, 'new_slug' => $post->slug] : [],
        );

        $message = "{$post->title} güncellendi.";

        if ($previousSlug !== $post->slug) {
            $this->redirects->move('/'.$previousSlug.'/', $post->url());
            $message .= " Adres değişti; /{$previousSlug}/ için 301 yönlendirme eklendi.";
        }

        return redirect()->route('admin.posts.edit', $post)->with('status', $message);
    }

    public function destroy(Post $post): RedirectResponse
    {
        $title = $post->title;
        $post->delete();

        $this->logger->log('post.deleted', "Blog yazısı arşivlendi: {$title}");

        return redirect()->route('admin.posts.index')->with('status', "{$title} arşivlendi.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Post $post = null): array
    {
        $validator = ValidatorFactory::make($request->all(), [
            'title' => ['required', 'string', 'max:255'],
            'slug' => [
                'nullable', 'string', 'max:255', 'regex:/^[a-z0-9-]+$/',
                Rule::unique('posts', 'slug')->ignore($post?->id),
            ],
            'excerpt' => ['nullable', 'string', 'max:2000'],
            'content' => ['nullable', 'string', 'max:400000'],
            'status' => ['required', Rule::enum(ContentStatus::class)],
            'featured_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'author_name' => ['nullable', 'string', 'max:255'],
            'published_at' => ['nullable', 'date'],
            'categories' => ['array'],
            'categories.*' => ['integer', 'exists:post_categories,id'],
            'tags' => ['array'],
            'tags.*' => ['integer', 'exists:post_tags,id'],
            ...SeoMetaWriter::rules(),
        ], [
            'slug.regex' => 'Slug yalnızca küçük harf, rakam ve tire içerebilir.',
        ]);

        $validator->after(fn (Validator $v) => $this->assertPathIsFree($v, $request, $post));

        return $validator->validate();
    }

    /**
     * Blog yazilari kok seviyeden yayinlanir; sayfa sluglariyla catisabilir.
     */
    private function assertPathIsFree(Validator $validator, Request $request, ?Post $post): void
    {
        $slug = $this->slugs->slugify($request->string('slug')->value() ?: $request->string('title')->value());
        $path = UrlMap::normalize('/'.$slug);

        $taken = UrlMap::query()
            ->where('path', $path)
            ->when($post !== null, fn (Builder $q) => $q->whereNot(
                fn (Builder $inner) => $inner->where('routable_type', $post->getMorphClass())
                    ->where('routable_id', $post->getKey()),
            ))
            ->exists();

        if ($taken) {
            $validator->errors()->add('slug', "{$path} adresi başka bir içerik tarafından kullanılıyor.");
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data, ?Post $post = null): array
    {
        return [
            'title' => $data['title'],
            'slug' => $this->slugs->unique($data['slug'] ?? '' ?: $data['title'], Post::class, $post?->id),
            'excerpt' => $data['excerpt'] ?? null,
            'content' => $data['content'] ?? null,
            'status' => $data['status'],
            'featured_media_id' => $data['featured_media_id'] ?? null,
            'author_name' => $data['author_name'] ?? null,
            'reading_minutes' => $this->readingMinutes($data['content'] ?? ''),
            'published_at' => $data['published_at'] ?? $post?->published_at ?? now(),
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncTaxonomy(Post $post, array $data): void
    {
        $post->categories()->sync($data['categories'] ?? []);
        $post->tags()->sync($data['tags'] ?? []);
    }

    private function readingMinutes(string $content): ?int
    {
        $words = Str::of($content)->stripTags()->squish()->explode(' ')->filter()->count();

        return $words === 0 ? null : max(1, (int) ceil($words / self::WORDS_PER_MINUTE));
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(Post $post): array
    {
        return [
            'post' => $post,
            'categories' => PostCategory::query()->orderBy('name')->get(),
            'tags' => PostTag::query()->orderBy('name')->get(),
            'statuses' => ContentStatus::cases(),
        ];
    }
}
