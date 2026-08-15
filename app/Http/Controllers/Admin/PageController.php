<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\ContentStatus;
use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\UrlMap;
use App\Services\Seo\RedirectWriter;
use App\Services\Seo\SeoMetaWriter;
use App\Support\Audit\ActivityLogger;
use App\Support\Content\SlugGenerator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator as ValidatorFactory;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;
use Illuminate\View\View;

class PageController extends Controller
{
    public function __construct(
        private readonly SlugGenerator $slugs,
        private readonly SeoMetaWriter $seo,
        private readonly ActivityLogger $logger,
        private readonly RedirectWriter $redirects,
    ) {}

    public function index(Request $request): View
    {
        return view('admin.pages.index', [
            'pages' => Page::query()
                ->with('parent')
                ->when($request->string('q')->value(), fn (Builder $q, string $term) => $q->where('title', 'like', "%{$term}%"))
                ->when($request->filled('status'), fn (Builder $q) => $q->where('status', $request->string('status')))
                ->orderBy('position')
                ->orderBy('title')
                ->paginate(30)
                ->withQueryString(),
            'statuses' => ContentStatus::cases(),
        ]);
    }

    public function create(): View
    {
        return view('admin.pages.create', [
            'page' => new Page,
            'parents' => $this->parentOptions(),
            'statuses' => ContentStatus::cases(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $page = Page::query()->create($this->attributes($data));
        $this->seo->save($page, $data['seo'] ?? []);

        $this->logger->log('page.created', "Sayfa oluşturuldu: {$page->title}", $page);

        return redirect()->route('admin.pages.edit', $page)->with('status', "{$page->title} oluşturuldu.");
    }

    public function edit(Page $page): View
    {
        return view('admin.pages.edit', [
            'page' => $page->load('seoMeta'),
            'parents' => $this->parentOptions($page),
            'statuses' => ContentStatus::cases(),
        ]);
    }

    public function update(Request $request, Page $page): RedirectResponse
    {
        $data = $this->validated($request, $page);
        $previousPath = $page->canonicalPath();

        $page->update($this->attributes($data, $page));
        $this->seo->save($page, $data['seo'] ?? []);

        $newPath = $page->canonicalPath();

        $this->logger->log(
            'page.updated',
            "Sayfa güncellendi: {$page->title}",
            $page,
            $previousPath !== $newPath ? ['previous_path' => $previousPath, 'new_path' => $newPath] : [],
        );

        $message = "{$page->title} güncellendi.";

        if ($previousPath !== $newPath) {
            $this->redirects->move($previousPath, $newPath);
            $message .= " Adres değişti; {$previousPath} için 301 yönlendirme eklendi.";
        }

        return redirect()->route('admin.pages.edit', $page)->with('status', $message);
    }

    public function destroy(Page $page): RedirectResponse
    {
        if ($page->children()->exists()) {
            return back()->withErrors(['page' => 'Bu sayfanın alt sayfaları var. Önce onları taşıyın veya silin.']);
        }

        $title = $page->title;
        $page->delete();

        $this->logger->log('page.deleted', "Sayfa arşivlendi: {$title}");

        return redirect()->route('admin.pages.index')->with('status', "{$title} arşivlendi.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Page $page = null): array
    {
        $validator = ValidatorFactory::make($request->all(), [
            'title' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9-]+$/'],
            'parent_id' => [
                'nullable', 'integer', Rule::exists('pages', 'id'),
                Rule::notIn($page !== null ? $this->descendantIds($page) : []),
            ],
            'content' => ['nullable', 'string', 'max:400000'],
            'excerpt' => ['nullable', 'string', 'max:2000'],
            'template' => ['required', Rule::in(['default', 'full-width', 'landing', 'legal'])],
            'status' => ['required', Rule::enum(ContentStatus::class)],
            'featured_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'position' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'published_at' => ['nullable', 'date'],
            ...SeoMetaWriter::rules(),
        ], [
            'slug.regex' => 'Slug yalnızca küçük harf, rakam ve tire içerebilir.',
            'parent_id.not_in' => 'Bir sayfa kendisinin veya alt sayfasının altına taşınamaz.',
        ]);

        $validator->after(fn (Validator $v) => $this->assertPathIsFree($v, $request, $page));

        return $validator->validate();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data, ?Page $page = null): array
    {
        $parentId = $data['parent_id'] ?? null;

        return [
            'parent_id' => $parentId,
            'title' => $data['title'],
            'slug' => $this->slugs->unique(
                $data['slug'] ?? '' ?: $data['title'],
                Page::class,
                $page?->id,
                scope: fn (Builder $query) => $query->where('parent_id', $parentId),
            ),
            'content' => $data['content'] ?? null,
            'excerpt' => $data['excerpt'] ?? null,
            'template' => $data['template'],
            'status' => $data['status'],
            'featured_media_id' => $data['featured_media_id'] ?? null,
            'position' => $data['position'] ?? 0,
            'published_at' => $data['published_at'] ?? $page?->published_at ?? now(),
        ];
    }

    /**
     * Sayfa ve blog yazisi sluglari ayni kok ad alanini paylasir. Catisma
     * veritabaninda da engellidir; burada anlasilir bir mesaja cevrilir.
     */
    private function assertPathIsFree(Validator $validator, Request $request, ?Page $page): void
    {
        $slug = $this->slugs->slugify($request->string('slug')->value() ?: $request->string('title')->value());
        $parent = $request->filled('parent_id') ? Page::query()->find($request->integer('parent_id')) : null;
        $path = UrlMap::normalize(($parent?->canonicalPath() ?? '/').$slug);

        $taken = UrlMap::query()
            ->where('path', $path)
            ->when($page !== null, fn (Builder $q) => $q->whereNot(
                fn (Builder $inner) => $inner->where('routable_type', $page->getMorphClass())
                    ->where('routable_id', $page->getKey()),
            ))
            ->exists();

        if ($taken) {
            $validator->errors()->add('slug', "{$path} adresi başka bir içerik tarafından kullanılıyor.");
        }
    }

    /**
     * @return Collection<int, Page>
     */
    private function parentOptions(?Page $exclude = null): Collection
    {
        return Page::query()
            ->whereKeyNot($exclude !== null ? $this->descendantIds($exclude) : [])
            ->orderBy('title')
            ->get();
    }

    /**
     * @return list<int>
     */
    private function descendantIds(Page $page): array
    {
        $ids = [$page->id];
        $frontier = [$page->id];

        while ($frontier !== []) {
            $frontier = Page::query()->whereIn('parent_id', $frontier)->pluck('id')->all();
            $ids = [...$ids, ...$frontier];
        }

        return $ids;
    }
}
