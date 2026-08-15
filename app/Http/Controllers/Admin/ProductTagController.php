<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ProductTag;
use App\Services\Seo\SeoMetaWriter;
use App\Support\Audit\ActivityLogger;
use App\Support\Content\SlugGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProductTagController extends Controller
{
    public function __construct(
        private readonly SlugGenerator $slugs,
        private readonly SeoMetaWriter $seo,
        private readonly ActivityLogger $logger,
    ) {}

    public function index(Request $request): View
    {
        return view('admin.product-tags.index', [
            'tags' => ProductTag::query()
                ->withCount('products')
                ->when($request->string('q')->value(), fn ($query, string $term) => $query->where('name', 'like', "%{$term}%"))
                ->orderBy('name')
                ->paginate(50)
                ->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('admin.product-tags.create', ['tag' => new ProductTag]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $tag = ProductTag::query()->create($this->attributes($data));
        $this->seo->save($tag, $data['seo'] ?? []);

        $this->logger->log('product_tag.created', "Etiket oluşturuldu: {$tag->name}", $tag);

        return redirect()->route('admin.product-tags.index')->with('status', "{$tag->name} oluşturuldu.");
    }

    public function edit(ProductTag $productTag): View
    {
        return view('admin.product-tags.edit', ['tag' => $productTag]);
    }

    public function update(Request $request, ProductTag $productTag): RedirectResponse
    {
        $data = $this->validated($request, $productTag);

        $productTag->update($this->attributes($data, $productTag));
        $this->seo->save($productTag, $data['seo'] ?? []);

        $this->logger->log('product_tag.updated', "Etiket güncellendi: {$productTag->name}", $productTag);

        return redirect()->route('admin.product-tags.index')->with('status', "{$productTag->name} güncellendi.");
    }

    public function destroy(ProductTag $productTag): RedirectResponse
    {
        $name = $productTag->name;
        $productTag->delete();

        $this->logger->log('product_tag.deleted', "Etiket silindi: {$name}");

        return redirect()->route('admin.product-tags.index')->with('status', "{$name} silindi.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?ProductTag $tag = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9-]+$/', Rule::unique('product_tags', 'slug')->ignore($tag?->id)],
            'description' => ['nullable', 'string', 'max:5000'],
            ...SeoMetaWriter::rules(),
        ], [
            'slug.regex' => 'Slug yalnızca küçük harf, rakam ve tire içerebilir.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data, ?ProductTag $tag = null): array
    {
        return [
            'name' => $data['name'],
            'slug' => $this->slugs->unique($data['slug'] ?? '' ?: $data['name'], ProductTag::class, $tag?->id),
            'description' => $data['description'] ?? null,
        ];
    }
}
