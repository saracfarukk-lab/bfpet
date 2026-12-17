<?php

declare(strict_types=1);

use App\Http\Controllers\Storefront\AccountAuthController;
use App\Http\Controllers\Storefront\AccountController;
use App\Http\Controllers\Storefront\AkakceFeedController;
use App\Http\Controllers\Storefront\BlogController;
use App\Http\Controllers\Storefront\CartController;
use App\Http\Controllers\Storefront\CatchAllController;
use App\Http\Controllers\Storefront\CategoryController;
use App\Http\Controllers\Storefront\CheckoutController;
use App\Http\Controllers\Storefront\ContactController;
use App\Http\Controllers\Storefront\EngagementController;
use App\Http\Controllers\Storefront\HomeController;
use App\Http\Controllers\Storefront\PasswordResetController;
use App\Http\Controllers\Storefront\PaymentController;
use App\Http\Controllers\Storefront\ProductController;
use App\Http\Controllers\Storefront\ProjectReferenceController;
use App\Http\Controllers\Storefront\QuickOrderController;
use App\Http\Controllers\Storefront\QuoteController;
use App\Http\Controllers\Storefront\RobotsController;
use App\Http\Controllers\Storefront\SearchController;
use App\Http\Controllers\Storefront\SitemapController;
use App\Http\Controllers\Storefront\TagController;
use App\Http\Controllers\Storefront\WholesaleController;
use Illuminate\Support\Facades\Route;

$urls = config('kosar.urls');

Route::get('/', HomeController::class)->name('home');

Route::get('sitemap.xml', [SitemapController::class, 'index'])->name('sitemap.index');
Route::get('sitemap_index.xml', [SitemapController::class, 'index']);
Route::get('sitemap-{type}.xml', [SitemapController::class, 'show'])
    ->where('type', 'pages|posts|products|categories|post-categories|tags')
    ->name('sitemap.show');
Route::permanentRedirect('product-sitemap.xml', '/sitemap-products.xml');
Route::permanentRedirect('page-sitemap.xml', '/sitemap-pages.xml');
Route::permanentRedirect('post-sitemap.xml', '/sitemap-posts.xml');
Route::permanentRedirect('category-sitemap.xml', '/sitemap-post-categories.xml');
Route::permanentRedirect('product_cat-sitemap.xml', '/sitemap-categories.xml');
Route::permanentRedirect('product_tag-sitemap.xml', '/sitemap-tags.xml');
Route::permanentRedirect('product-tag-sitemap.xml', '/sitemap-tags.xml');
Route::get('robots.txt', RobotsController::class)->name('robots');
Route::get('feeds/akakce.xml', AkakceFeedController::class)->name('feeds.akakce');

Route::get($urls['product_base'].'/{slug}', [ProductController::class, 'show'])
    ->name('products.show');

Route::get($urls['category_base'].'/{path}/page/{page}', [CategoryController::class, 'page'])
    ->where(['path' => '.+', 'page' => '[2-9]|[1-9][0-9]+'])
    ->name('categories.page');
Route::get($urls['category_base'].'/{path}', [CategoryController::class, 'show'])
    ->where('path', '.+')
    ->name('categories.show');

Route::get($urls['tag_base'].'/{slug}', [TagController::class, 'show'])
    ->name('tags.show');

Route::get($urls['blog_archive'].'/page/{page}', [BlogController::class, 'page'])
    ->where('page', '[2-9]|[1-9][0-9]+')
    ->name('blog.page');
Route::get($urls['blog_archive'], [BlogController::class, 'index'])->name('blog.index');
Route::get('category/{slug}/page/{page}', [BlogController::class, 'categoryPage'])
    ->where('page', '[2-9]|[1-9][0-9]+')
    ->name('blog.categories.page');
Route::get('category/{slug}', [BlogController::class, 'category'])
    ->name('blog.categories.show');

Route::get('ara', SearchController::class)->name('search');
Route::get('toptan', WholesaleController::class)->name('wholesale');

Route::get('referanslar', [ProjectReferenceController::class, 'index'])->name('project-references.index');
Route::get('referanslar/{slug}', [ProjectReferenceController::class, 'show'])->name('project-references.show');

// Bayi modunda sepet ve odeme yalnizca onayli bayiye acik (kapaliysa middleware gecirir).
Route::middleware('dealer.approved')->group(function () use ($urls): void {
    Route::get($urls['cart'], [CartController::class, 'show'])->name('cart.show');
    Route::post($urls['cart'].'/ekle', [CartController::class, 'add'])->name('cart.add');
    Route::post($urls['cart'].'/guncelle', [CartController::class, 'update'])->name('cart.update');
    Route::post($urls['cart'].'/sil', [CartController::class, 'remove'])->name('cart.remove');
    Route::post($urls['cart'].'/kupon', [CartController::class, 'coupon'])->name('cart.coupon');
    Route::delete($urls['cart'].'/kupon', [CartController::class, 'removeCoupon'])->name('cart.coupon.remove');
    Route::get($urls['checkout'], [CheckoutController::class, 'show'])->name('checkout.show');
    Route::post($urls['checkout'], [CheckoutController::class, 'store'])->name('checkout.store');
});

Route::get($urls['checkout'].'/alindi', [CheckoutController::class, 'thanks'])->name('checkout.thanks');
// N Kolay failUrl bazen POST ile döner; GET ile aynı ekranı göster.
Route::match(['get', 'post'], $urls['checkout'].'/pay/{order:number}', [PaymentController::class, 'pay'])
    ->name('checkout.pay');
Route::post($urls['checkout'].'/pay/{order:number}/simule', [PaymentController::class, 'simulate'])->name('checkout.simulate');
Route::post($urls['checkout'].'/paytr/bildirim', [PaymentController::class, 'paytrCallback'])->name('payment.paytr.callback');
Route::post($urls['checkout'].'/nkolay/bildirim', [PaymentController::class, 'nkolayCallback'])->name('payment.nkolay.callback');
Route::match(['get', 'post'], $urls['checkout'].'/nkolay/hata/{order:number}', [PaymentController::class, 'nkolayFail'])
    ->name('payment.nkolay.fail');

Route::middleware('guest:customer')->group(function () use ($urls): void {
    Route::get($urls['account'].'/giris', [AccountAuthController::class, 'showLogin'])->name('account.login');
    Route::post($urls['account'].'/giris', [AccountAuthController::class, 'login'])->name('account.login.store');
    Route::get($urls['account'].'/kayit', [AccountAuthController::class, 'showRegister'])->name('account.register');
    Route::post($urls['account'].'/kayit', [AccountAuthController::class, 'register'])->name('account.register.store');
    Route::get($urls['account'].'/parola', [PasswordResetController::class, 'request'])->name('account.password.request');
    Route::post($urls['account'].'/parola', [PasswordResetController::class, 'email'])->name('account.password.email');
    Route::get($urls['account'].'/parola/sifirla/{token}', [PasswordResetController::class, 'reset'])->name('account.password.reset');
    Route::post($urls['account'].'/parola/sifirla', [PasswordResetController::class, 'update'])->name('account.password.update');
});
Route::post($urls['account'].'/cikis', [AccountAuthController::class, 'logout'])->name('account.logout');

Route::middleware(['auth:customer', 'customer.active'])->group(function () use ($urls): void {
    Route::get($urls['account'], [AccountController::class, 'show'])->name('account.show');
    Route::get($urls['account'].'/siparisler', [AccountController::class, 'orders'])->name('account.orders');
    Route::get($urls['account'].'/siparisler/{number}', [AccountController::class, 'order'])->name('account.orders.show');
    Route::post($urls['account'].'/siparisler/{number}/tekrarla', [QuickOrderController::class, 'reorder'])->middleware('dealer.approved')->name('account.orders.reorder');
    Route::get($urls['account'].'/hizli-siparis', [QuickOrderController::class, 'show'])->middleware('dealer.approved')->name('account.quick-order');
    Route::post($urls['account'].'/hizli-siparis', [QuickOrderController::class, 'store'])->middleware('dealer.approved')->name('account.quick-order.store');
    Route::get($urls['account'].'/adresler', [AccountController::class, 'addresses'])->name('account.addresses');
    Route::post($urls['account'].'/adresler', [AccountController::class, 'storeAddress'])->name('account.addresses.store');
    Route::put($urls['account'].'/adresler/{address}', [AccountController::class, 'updateAddress'])->name('account.addresses.update');
    Route::delete($urls['account'].'/adresler/{address}', [AccountController::class, 'destroyAddress'])->name('account.addresses.destroy');
    Route::get($urls['account'].'/hesap', [AccountController::class, 'profile'])->name('account.profile');
    Route::put($urls['account'].'/hesap', [AccountController::class, 'updateProfile'])->name('account.profile.update');
});

Route::get('teklif', [QuoteController::class, 'create'])->name('quotes.create');
Route::post('teklif', [QuoteController::class, 'store'])->name('quotes.store');
Route::post('iletisim', [ContactController::class, 'store'])->name('contact.store');
Route::post('bulten', [EngagementController::class, 'subscribe'])
    ->middleware('throttle:5,1')
    ->name('newsletter.subscribe');
Route::post($urls['product_base'].'/{slug}/yorum', [EngagementController::class, 'storeReview'])
    ->middleware('throttle:3,1')
    ->name('products.review');

Route::get('{path}', CatchAllController::class)
    ->where('path', '.+')
    ->name('content.show');
