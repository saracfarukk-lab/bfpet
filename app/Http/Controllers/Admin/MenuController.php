<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\Post;
use App\Models\ProductCategory;
use App\Support\Audit\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MenuController extends Controller
{
    /**
     * Menu baglantisi verilebilecek icerik turleri. Bagli icerikte slug
     * degistiginde menu adresi kendiliginden guncellenir.
     *
     * @var array<string, class-string>
     */
    private const LINKABLE_TYPES = [
        'page' => Page::class,
        'post' => Post::class,
        'product_category' => ProductCategory::class,
    ];

    public function __construct(private readonly ActivityLogger $logger) {}

    public function index(): View
    {
        Menu::ensureSlots();

        return view('admin.menus.index', [
            'menus' => Menu::query()->withCount('items')->orderBy('name')->get(),
            'slots' => Menu::SLOTS,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'location' => ['required', 'string', 'max:60', 'regex:/^[a-z0-9_-]+$/', 'unique:menus,location'],
        ], [
            'location.regex' => 'Konum anahtarı yalnızca küçük harf, rakam, tire ve alt çizgi içerebilir.',
            'location.unique' => 'Bu konumda zaten bir menü var.',
        ]);

        $menu = Menu::query()->create($data);

        $this->logger->log('menu.created', "Menü oluşturuldu: {$menu->name}", $menu);

        return redirect()->route('admin.menus.edit', $menu)->with('status', "{$menu->name} oluşturuldu.");
    }

    public function edit(Menu $menu): View
    {
        return view('admin.menus.edit', [
            'menu' => $menu->load('items.linkable'),
            'linkTargets' => $this->linkTargets(),
        ]);
    }

    public function update(Request $request, Menu $menu): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'items' => ['array', 'max:200'],
            'items.*.id' => ['nullable', 'integer', Rule::exists('menu_items', 'id')->where('menu_id', $menu->id)],
            'items.*.label' => ['required', 'string', 'max:255'],
            'items.*.link' => ['nullable', 'string', 'max:500'],
            'items.*.parent_index' => ['nullable', 'integer', 'min:0'],
            'items.*.target' => ['required', Rule::in(['_self', '_blank'])],
            'items.*.icon' => ['nullable', 'string', 'max:60'],
            'items.*.is_highlighted' => ['boolean'],
        ]);

        DB::transaction(function () use ($menu, $data): void {
            $menu->update(['name' => $data['name']]);
            $this->syncItems($menu, $data['items'] ?? []);
        });

        $this->logger->log('menu.updated', "Menü güncellendi: {$menu->name}", $menu);

        return redirect()->route('admin.menus.edit', $menu)->with('status', "{$menu->name} güncellendi.");
    }

    public function destroy(Menu $menu): RedirectResponse
    {
        $name = $menu->name;
        $menu->delete();

        $this->logger->log('menu.deleted', "Menü silindi: {$name}");

        return redirect()->route('admin.menus.index')->with('status', "{$name} silindi.");
    }

    /**
     * Formdaki satirlar sirayla islenir. parent_index, ust ogenin ayni
     * gonderimdeki sira numarasidir; boylece yeni ogeler de agaca girebilir.
     *
     * @param  array<int, array<string, mixed>>  $rows
     */
    private function syncItems(Menu $menu, array $rows): void
    {
        $existing = $menu->items()->get()->keyBy('id');
        $idByIndex = [];
        $keptIds = [];

        foreach (array_values($rows) as $index => $row) {
            [$type, $id, $url] = $this->parseLink((string) ($row['link'] ?? ''));

            $attributes = [
                'label' => $row['label'],
                'url' => $url,
                'linkable_type' => $type,
                'linkable_id' => $id,
                'target' => $row['target'],
                'icon' => $row['icon'] ?? null,
                'is_highlighted' => (bool) ($row['is_highlighted'] ?? false),
                'position' => $index,
                'parent_id' => $idByIndex[$row['parent_index'] ?? null] ?? null,
            ];

            $item = $existing->get((int) ($row['id'] ?? 0));

            if ($item instanceof MenuItem) {
                $item->update($attributes);
            } else {
                $item = $menu->items()->create($attributes);
            }

            $idByIndex[$index] = $item->id;
            $keptIds[] = $item->id;
        }

        $menu->items()->whereKeyNot($keptIds)->delete();
    }

    /**
     * "page:12" gibi bir referansi icerik baglantisina, diger her seyi
     * serbest adrese cevirir.
     *
     * @return array{0: class-string|null, 1: int|null, 2: string|null}
     */
    private function parseLink(string $link): array
    {
        if (! str_contains($link, ':')) {
            return [null, null, $link !== '' ? $link : null];
        }

        [$key, $id] = explode(':', $link, 2);
        $class = self::LINKABLE_TYPES[$key] ?? null;

        if ($class === null || ! ctype_digit($id)) {
            return [null, null, $link];
        }

        return [$class, (int) $id, null];
    }

    /**
     * Formdaki "bağlantı" listesi: gruplanmis icerik secenekleri.
     *
     * @return array<string, array<string, string>>
     */
    private function linkTargets(): array
    {
        return [
            'Sayfalar' => Page::query()->orderBy('title')->get()
                ->mapWithKeys(fn (Page $page): array => ['page:'.$page->id => $page->title])->all(),
            'Ürün kategorileri' => ProductCategory::query()->orderBy('path')->get()
                ->mapWithKeys(fn (ProductCategory $c): array => ['product_category:'.$c->id => $c->path])->all(),
            'Blog yazıları' => Post::query()->orderByDesc('published_at')->limit(100)->get()
                ->mapWithKeys(fn (Post $post): array => ['post:'.$post->id => $post->title])->all(),
        ];
    }
}
