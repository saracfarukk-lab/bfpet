<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\Auth\Permissions;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Vitrin yönetim hub — banner/menü/tema/ayarlar tek giriş.
 * Mevcut ekranlara yönlendirir; vitrin Blade yeniden yazılmaz.
 */
class StorefrontHubController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();

        $cards = array_values(array_filter([
            [
                'title' => 'Ana sayfa düzenleyici',
                'detail' => 'Banner ve vitrin blokları',
                'url' => route('admin.home-banners.builder'),
                'permission' => Permissions::CONTENT_PAGES,
            ],
            [
                'title' => 'Tema yönetimi',
                'detail' => 'Renk, font, radius, önizleme',
                'url' => route('admin.theme.edit'),
                'permission' => Permissions::SETTINGS_MANAGE,
            ],
            [
                'title' => 'Site ayarları',
                'detail' => 'Mağaza, iletişim, kargo, SEO alanları',
                'url' => route('admin.settings.edit'),
                'permission' => Permissions::SETTINGS_MANAGE,
            ],
            [
                'title' => 'Menüler',
                'detail' => 'Header / footer menü yapısı',
                'url' => route('admin.menus.index'),
                'permission' => Permissions::CONTENT_MENUS,
            ],
            [
                'title' => 'Sayfalar',
                'detail' => 'Kurumsal ve statik sayfalar',
                'url' => route('admin.pages.index'),
                'permission' => Permissions::CONTENT_PAGES,
            ],
            [
                'title' => 'Blog',
                'detail' => 'Yazılar ve taksonomi',
                'url' => route('admin.posts.index'),
                'permission' => Permissions::CONTENT_BLOG,
            ],
            [
                'title' => 'Medya',
                'detail' => 'Görsel kütüphanesi',
                'url' => route('admin.media.index'),
                'permission' => Permissions::CONTENT_MEDIA,
            ],
            [
                'title' => 'Referans projeler',
                'detail' => 'Kurumsal referans içerikleri',
                'url' => route('admin.project-references.index'),
                'permission' => Permissions::CONTENT_PAGES,
            ],
        ], fn (array $card): bool => $user->hasPermission($card['permission'])));

        abort_if($cards === [], 403);

        return view('admin.storefront.hub', [
            'cards' => $cards,
        ]);
    }
}
