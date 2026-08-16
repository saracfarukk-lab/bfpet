<?php

declare(strict_types=1);

namespace App\Support\Admin;

use App\Models\Customer;
use App\Models\Order;
use App\Models\OrderReturn;
use App\Models\Page;
use App\Models\Post;
use App\Models\Product;
use App\Models\User;
use App\Support\Auth\Permissions;

/**
 * Panel global arama — yetkiye göre ürün / sipariş / müşteri / içerik / iade.
 */
final class GlobalSearch
{
    private const PER_GROUP = 6;

    /**
     * @return list<array{group: string, label: string, items: list<array{title: string, subtitle: string, url: string}>}>
     */
    public function search(User $user, string $term): array
    {
        $term = trim($term);

        if (mb_strlen($term) < 2) {
            return [];
        }

        $groups = [];

        if ($user->hasPermission(Permissions::PRODUCTS_VIEW)) {
            $items = Product::query()
                ->where(function ($q) use ($term): void {
                    $q->where('name', 'like', "%{$term}%")
                        ->orWhere('sku', 'like', "%{$term}%")
                        ->orWhere('slug', 'like', "%{$term}%")
                        ->orWhere('barcode', 'like', "%{$term}%");
                })
                ->orderByDesc('id')
                ->limit(self::PER_GROUP)
                ->get(['id', 'name', 'sku', 'status'])
                ->map(fn (Product $p): array => [
                    'title' => $p->name,
                    'subtitle' => trim(($p->sku ? $p->sku.' · ' : '').($p->status?->label() ?? '')),
                    'url' => route('admin.products.edit', $p),
                ])
                ->all();

            if ($items !== []) {
                $groups[] = ['group' => 'products', 'label' => 'Ürünler', 'items' => $items];
            }
        }

        if ($user->hasPermission(Permissions::ORDERS_VIEW)) {
            $items = Order::query()
                ->with('customer:id,first_name,last_name,email')
                ->where(function ($q) use ($term): void {
                    $q->where('number', 'like', "%{$term}%")
                        ->orWhereHas('customer', fn ($c) => $c
                            ->where('email', 'like', "%{$term}%")
                            ->orWhere('first_name', 'like', "%{$term}%")
                            ->orWhere('last_name', 'like', "%{$term}%")
                            ->orWhere('phone', 'like', "%{$term}%"));
                })
                ->latest('id')
                ->limit(self::PER_GROUP)
                ->get()
                ->map(fn (Order $o): array => [
                    'title' => $o->number,
                    'subtitle' => trim($o->customerName().' · '.($o->status?->label() ?? '')),
                    'url' => route('admin.orders.show', $o),
                ])
                ->all();

            if ($items !== []) {
                $groups[] = ['group' => 'orders', 'label' => 'Siparişler', 'items' => $items];
            }

            $returns = OrderReturn::query()
                ->with('order:id,number')
                ->where(function ($q) use ($term): void {
                    $q->where('number', 'like', "%{$term}%")
                        ->orWhereHas('order', fn ($o) => $o->where('number', 'like', "%{$term}%"));
                })
                ->latest('id')
                ->limit(self::PER_GROUP)
                ->get()
                ->map(fn (OrderReturn $r): array => [
                    'title' => $r->number,
                    'subtitle' => ($r->order?->number ?? '—').' · '.($r->status?->label() ?? ''),
                    'url' => route('admin.returns.show', $r),
                ])
                ->all();

            if ($returns !== []) {
                $groups[] = ['group' => 'returns', 'label' => 'İadeler', 'items' => $returns];
            }
        }

        if ($user->hasPermission(Permissions::CUSTOMERS_VIEW)) {
            $items = Customer::query()
                ->where(function ($q) use ($term): void {
                    $q->where('email', 'like', "%{$term}%")
                        ->orWhere('first_name', 'like', "%{$term}%")
                        ->orWhere('last_name', 'like', "%{$term}%")
                        ->orWhere('phone', 'like', "%{$term}%");
                })
                ->orderByDesc('id')
                ->limit(self::PER_GROUP)
                ->get(['id', 'first_name', 'last_name', 'email'])
                ->map(fn (Customer $c): array => [
                    'title' => trim($c->first_name.' '.$c->last_name) ?: $c->email,
                    'subtitle' => (string) $c->email,
                    'url' => route('admin.customers.show', $c),
                ])
                ->all();

            if ($items !== []) {
                $groups[] = ['group' => 'customers', 'label' => 'Müşteriler', 'items' => $items];
            }
        }

        if ($user->hasPermission(Permissions::CONTENT_PAGES)) {
            $items = Page::query()
                ->where(function ($q) use ($term): void {
                    $q->where('title', 'like', "%{$term}%")
                        ->orWhere('slug', 'like', "%{$term}%");
                })
                ->orderByDesc('id')
                ->limit(self::PER_GROUP)
                ->get(['id', 'title', 'slug'])
                ->map(fn (Page $p): array => [
                    'title' => $p->title,
                    'subtitle' => '/'.$p->slug.'/',
                    'url' => route('admin.pages.edit', $p),
                ])
                ->all();

            if ($items !== []) {
                $groups[] = ['group' => 'pages', 'label' => 'Sayfalar', 'items' => $items];
            }
        }

        if ($user->hasPermission(Permissions::CONTENT_BLOG)) {
            $items = Post::query()
                ->where(function ($q) use ($term): void {
                    $q->where('title', 'like', "%{$term}%")
                        ->orWhere('slug', 'like', "%{$term}%");
                })
                ->orderByDesc('id')
                ->limit(self::PER_GROUP)
                ->get(['id', 'title', 'slug'])
                ->map(fn (Post $p): array => [
                    'title' => $p->title,
                    'subtitle' => '/'.$p->slug.'/',
                    'url' => route('admin.posts.edit', $p),
                ])
                ->all();

            if ($items !== []) {
                $groups[] = ['group' => 'posts', 'label' => 'Blog', 'items' => $items];
            }
        }

        return $groups;
    }
}
