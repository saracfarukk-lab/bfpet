<?php

declare(strict_types=1);

namespace App\Support\Storefront;

use App\Models\Menu;
use App\Models\MenuItem;
use App\Models\Page;
use App\Models\ProductCategory;
use Illuminate\Support\Collection;

/**
 * Vitrin menuleri ve kategori agaci. Layout her istekte bunlari bekler.
 */
class Navigation
{
    /**
     * @return Collection<int, MenuItem>
     */
    public function menu(string $location): Collection
    {
        $menu = Menu::query()
            ->where('location', $location)
            ->with([
                'rootItems.linkable',
                'rootItems.children.linkable',
                'rootItems.children.children.linkable',
            ])
            ->first();

        return $menu?->rootItems ?? collect();
    }

    /**
     * Header'da mega menu yoksa gorunur kok kategoriler kullanilir.
     *
     * @return Collection<int, ProductCategory>
     */
    public function catalogTree(): Collection
    {
        $visibleChildren = fn ($q) => $q
            ->where('is_visible', true)
            ->orderBy('position')
            ->orderBy('name');

        return ProductCategory::query()
            ->where('is_visible', true)
            ->whereNull('parent_id')
            ->with(['children' => function ($q) use ($visibleChildren): void {
                $visibleChildren($q);
                $q->with(['children' => $visibleChildren]);
            }])
            ->orderBy('position')
            ->orderBy('name')
            ->get();
    }

    /**
     * Footer kurumsal kolon: import edilen menü, yoksa yayındaki yasal sayfalar.
     *
     * @return Collection<int, array{label: string, url: string, cookie?: bool}>
     */
    public function legalItems(): Collection
    {
        $fromMenu = $this->menu('footer_legal')
            ->map(function (MenuItem $item): array {
                $cookie = str_contains(mb_strtolower($item->label), 'çerez');

                return [
                    'label' => $item->label,
                    'url' => $item->resolvedUrl(),
                    'cookie' => $cookie,
                ];
            })
            ->values();

        if ($fromMenu->isNotEmpty()) {
            if (! $fromMenu->contains(fn (array $item): bool => ! empty($item['cookie']))) {
                $fromMenu->push([
                    'label' => 'Çerez Ayarları',
                    'url' => '#',
                    'cookie' => true,
                ]);
            }

            return $fromMenu;
        }

        $items = collect();

        foreach ((array) config('kosar.storefront.legal_pages', []) as $slug => $label) {
            $page = Page::query()
                ->published()
                ->where('slug', $slug)
                ->first();

            if ($page === null) {
                continue;
            }

            $items->push([
                'label' => $label,
                'url' => $page->url(),
            ]);
        }

        $items->push([
            'label' => 'Çerez Ayarları',
            'url' => '#',
            'cookie' => true,
        ]);

        return $items;
    }
}
