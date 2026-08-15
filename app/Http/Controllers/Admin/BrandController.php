<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Brand;
use App\Services\Seo\SeoMetaWriter;
use App\Support\Audit\ActivityLogger;
use App\Support\Content\SlugGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BrandController extends Controller
{
    public function __construct(
        private readonly SlugGenerator $slugs,
        private readonly SeoMetaWriter $seo,
        private readonly ActivityLogger $logger,
    ) {}

    public function index(Request $request): View
    {
        return view('admin.brands.index', [
            'brands' => Brand::query()
                ->withCount('products')
                ->when($request->string('q')->value(), fn ($query, string $term) => $query->where('name', 'like', "%{$term}%"))
                ->orderBy('position')
                ->orderBy('name')
                ->paginate(30)
                ->withQueryString(),
        ]);
    }

    public function create(): View
    {
        return view('admin.brands.create', ['brand' => new Brand]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $brand = Brand::query()->create($this->attributes($data));
        $this->seo->save($brand, $data['seo'] ?? []);

        $this->logger->log('brand.created', "Marka oluşturuldu: {$brand->name}", $brand);

        return redirect()->route('admin.brands.index')->with('status', "{$brand->name} oluşturuldu.");
    }

    public function edit(Brand $brand): View
    {
        return view('admin.brands.edit', ['brand' => $brand]);
    }

    public function update(Request $request, Brand $brand): RedirectResponse
    {
        $data = $this->validated($request, $brand);

        $brand->update($this->attributes($data, $brand));
        $this->seo->save($brand, $data['seo'] ?? []);

        $this->logger->log('brand.updated', "Marka güncellendi: {$brand->name}", $brand);

        return redirect()->route('admin.brands.index')->with('status', "{$brand->name} güncellendi.");
    }

    public function destroy(Brand $brand): RedirectResponse
    {
        if ($brand->products()->exists()) {
            return back()->withErrors(['brand' => 'Bu markaya bağlı ürünler var. Önce ürünlerin markasını değiştirin.']);
        }

        $name = $brand->name;
        $brand->delete();

        $this->logger->log('brand.deleted', "Marka silindi: {$name}");

        return redirect()->route('admin.brands.index')->with('status', "{$name} silindi.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Brand $brand = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9-]+$/', Rule::unique('brands', 'slug')->ignore($brand?->id)],
            'description' => ['nullable', 'string', 'max:5000'],
            'logo_media_id' => ['nullable', 'integer', 'exists:media,id'],
            'position' => ['nullable', 'integer', 'min:0', 'max:65535'],
            ...SeoMetaWriter::rules(),
        ], [
            'slug.regex' => 'Slug yalnızca küçük harf, rakam ve tire içerebilir.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data, ?Brand $brand = null): array
    {
        return [
            'name' => $data['name'],
            'slug' => $this->slugs->unique($data['slug'] ?? '' ?: $data['name'], Brand::class, $brand?->id),
            'description' => $data['description'] ?? null,
            'logo_media_id' => $data['logo_media_id'] ?? null,
            'position' => $data['position'] ?? 0,
        ];
    }
}
