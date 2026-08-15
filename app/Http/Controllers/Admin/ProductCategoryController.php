<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductCategory;
use App\Services\Seo\RedirectWriter;
use App\Services\Seo\SeoMetaWriter;
use App\Support\Audit\ActivityLogger;
use App\Support\Content\SlugGenerator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductCategoryController extends Controller
{
    public function __construct(
        private readonly SlugGenerator $slugs,
        private readonly SeoMetaWriter $seo,
        private readonly ActivityLogger $logger,
        private readonly RedirectWriter $redirects,
    ) {}

    public function index(): View
    {
        return view('admin.product-categories.index', [
            // Kategori sayisi yonetilebilir buyuklukte; agacin tamami tek
            // sorguda okunup path sirasina gore duz listelenir.
            'categories' => ProductCategory::query()
                ->withCount('products')
                ->orderBy('path')
                ->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.product-categories.create', [
            'category' => new ProductCategory,
            'parents' => $this->parentOptions(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $category = ProductCategory::query()->create($this->attributes($data));
        $this->seo->save($category, $data['seo'] ?? []);

        $this->logger->log('product_category.created', "Kategori oluşturuldu: {$category->name}", $category);

        return redirect()->route('admin.product-categories.index')
            ->with('status', "{$category->name} oluşturuldu.");
    }

    public function edit(ProductCategory $productCategory): View
    {
        return view('admin.product-categories.edit', [
            'category' => $productCategory,
            'parents' => $this->parentOptions($productCategory),
        ]);
    }

    public function update(Request $request, ProductCategory $productCategory): RedirectResponse
    {
        $data = $this->validated($request, $productCategory);
        $previousPath = $productCategory->path;

        $productCategory->update($this->attributes($data, $productCategory));
        $this->seo->save($productCategory, $data['seo'] ?? []);

        $this->logger->log(
            'product_category.updated',
            "Kategori güncellendi: {$productCategory->name}",
            $productCategory,
            $previousPath !== $productCategory->path
                ? ['previous_path' => $previousPath, 'new_path' => $productCategory->path]
                : [],
        );

        $message = "{$productCategory->name} güncellendi.";

        if ($previousPath !== $productCategory->path) {
            $this->redirects->move(
                '/'.config('kosar.urls.category_base').'/'.$previousPath.'/',
                $productCategory->url(),
            );
            $message .= ' Adres değişti; eski adres için 301 yönlendirme eklendi.';
        }

        return redirect()->route('admin.product-categories.index')->with('status', $message);
    }

    public function destroy(ProductCategory $productCategory): RedirectResponse
    {
        if ($productCategory->children()->exists()) {
            return back()->withErrors(['category' => 'Bu kategorinin alt kategorileri var. Önce onları taşıyın veya silin.']);
        }

        if ($productCategory->products()->exists()) {
            return back()->withErrors(['category' => 'Bu kategoride ürünler var. Önce ürünleri başka kategoriye taşıyın.']);
        }

        $name = $productCategory->name;
        $productCategory->delete();

        $this->logger->log('product_category.deleted', "Kategori silindi: {$name}");

        return redirect()->route('admin.product-categories.index')->with('status', "{$name} silindi.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?ProductCategory $category = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9-]+$/'],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('product_categories', 'id'),
                // Kendini veya kendi altindaki bir dugumu ust secmek agaci bozar.
                Rule::notIn($category !== null ? $this->descendantIds($category) : []),
            ],
            'description' => ['nullable', 'string', 'max:5000'],
            'long_description' => ['nullable', 'string', 'max:100000'],
            'heading' => ['nullable', 'string', 'max:255'],
            'image_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'position' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'is_visible' => ['boolean'],
            ...SeoMetaWriter::rules(),
        ], [
            'slug.regex' => 'Slug yalnızca küçük harf, rakam ve tire içerebilir.',
            'parent_id.not_in' => 'Bir kategori kendisinin veya alt kategorisinin altına taşınamaz.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data, ?ProductCategory $category = null): array
    {
        $parentId = $data['parent_id'] ?? null;

        return [
            'parent_id' => $parentId,
            'name' => $data['name'],
            // Slug yalnizca ayni ust kategori altinda benzersiz olmalidir;
            // tam adres benzersizligini path sutunu garanti eder.
            'slug' => $this->slugs->unique(
                $data['slug'] ?? '' ?: $data['name'],
                ProductCategory::class,
                $category?->id,
                scope: fn (Builder $query) => $query->where('parent_id', $parentId),
            ),
            'description' => $data['description'] ?? null,
            'long_description' => $data['long_description'] ?? null,
            'heading' => $data['heading'] ?? null,
            'image_media_id' => $data['image_media_id'] ?? null,
            'position' => $data['position'] ?? 0,
            'is_visible' => (bool) ($data['is_visible'] ?? false),
        ];
    }

    /**
     * @return Collection<int, ProductCategory>
     */
    private function parentOptions(?ProductCategory $exclude = null): Collection
    {
        $excluded = $exclude !== null ? $this->descendantIds($exclude) : [];

        return ProductCategory::query()
            ->whereKeyNot($excluded)
            ->orderBy('path')
            ->get();
    }

    /**
     * Kendisi dahil tum alt agac kimlikleri.
     *
     * @return list<int>
     */
    private function descendantIds(ProductCategory $category): array
    {
        return ProductCategory::query()
            ->where('path', $category->path)
            ->orWhere('path', 'like', $category->path.'/%')
            ->pluck('id')
            ->all();
    }
}
