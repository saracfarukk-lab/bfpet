<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attribute;
use App\Models\AttributeValue;
use App\Support\Audit\ActivityLogger;
use App\Support\Content\SlugGenerator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AttributeController extends Controller
{
    public function __construct(
        private readonly SlugGenerator $slugs,
        private readonly ActivityLogger $logger,
    ) {}

    public function index(): View
    {
        return view('admin.attributes.index', [
            'attributes' => Attribute::query()
                ->withCount('values')
                ->orderBy('position')
                ->orderBy('name')
                ->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.attributes.create', ['attribute' => new Attribute]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $attribute = DB::transaction(function () use ($data): Attribute {
            $attribute = Attribute::query()->create($this->attributes($data));
            $this->syncValues($attribute, $data['values'] ?? '');

            return $attribute;
        });

        $this->logger->log('attribute.created', "Özellik oluşturuldu: {$attribute->name}", $attribute);

        return redirect()->route('admin.attributes.index')->with('status', "{$attribute->name} oluşturuldu.");
    }

    public function edit(Attribute $attribute): View
    {
        return view('admin.attributes.edit', [
            'attribute' => $attribute->load('values'),
        ]);
    }

    public function update(Request $request, Attribute $attribute): RedirectResponse
    {
        $data = $this->validated($request, $attribute);

        DB::transaction(function () use ($attribute, $data): void {
            $attribute->update($this->attributes($data, $attribute));
            $this->syncValues($attribute, $data['values'] ?? '');
        });

        $this->logger->log('attribute.updated', "Özellik güncellendi: {$attribute->name}", $attribute);

        return redirect()->route('admin.attributes.index')->with('status', "{$attribute->name} güncellendi.");
    }

    public function destroy(Attribute $attribute): RedirectResponse
    {
        $name = $attribute->name;
        $attribute->delete();

        $this->logger->log('attribute.deleted', "Özellik silindi: {$name}");

        return redirect()->route('admin.attributes.index')->with('status', "{$name} silindi.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, ?Attribute $attribute = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9-]+$/', Rule::unique('attributes', 'slug')->ignore($attribute?->id)],
            'legacy_taxonomy' => ['nullable', 'string', 'max:120', Rule::unique('attributes', 'legacy_taxonomy')->ignore($attribute?->id)],
            'type' => ['required', Rule::in(['select', 'color', 'text'])],
            'position' => ['nullable', 'integer', 'min:0', 'max:65535'],
            'values' => ['nullable', 'string', 'max:20000'],
        ], [
            'slug.regex' => 'Slug yalnızca küçük harf, rakam ve tire içerebilir.',
            'legacy_taxonomy.unique' => 'Bu WooCommerce taksonomisi başka bir özelliğe bağlı.',
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function attributes(array $data, ?Attribute $attribute = null): array
    {
        return [
            'name' => $data['name'],
            'slug' => $this->slugs->unique($data['slug'] ?? '' ?: $data['name'], Attribute::class, $attribute?->id),
            'legacy_taxonomy' => $data['legacy_taxonomy'] ?? null,
            'type' => $data['type'],
            'position' => $data['position'] ?? 0,
        ];
    }

    /**
     * Degerler formda satir satir girilir. Kullanimda olan bir deger
     * listeden cikarilirsa silinmez; yalnizca yeni ve mevcut olanlar guncellenir.
     */
    private function syncValues(Attribute $attribute, string $raw): void
    {
        $lines = collect(preg_split('/\r\n|\r|\n/', $raw) ?: [])
            ->map(fn (string $line): string => trim($line))
            ->filter()
            ->unique()
            ->values();

        $existing = $attribute->values()->get()->keyBy('value');
        $keptIds = [];

        foreach ($lines as $position => $value) {
            $slug = $this->slugs->unique(
                $value,
                AttributeValue::class,
                $existing->get($value)?->id,
                scope: fn (Builder $query) => $query->where('attribute_id', $attribute->id),
            );

            $model = $attribute->values()->updateOrCreate(
                ['value' => $value],
                ['slug' => $existing->get($value)?->slug ?? $slug, 'position' => $position],
            );

            $keptIds[] = $model->id;
        }

        $attribute->values()
            ->whereKeyNot($keptIds)
            ->whereDoesntHave('productAttributes')
            ->delete();
    }
}
