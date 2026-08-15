<?php

declare(strict_types=1);

namespace App\Providers;

use App\Auth\CustomerUserProvider;
use App\Auth\WordPressPasswordHasher;
use App\Services\Cart\CartManager;
use App\Support\Database\ReadOnlyConnectionGuard;
use App\Support\Safety\LiveWriteGuard;
use App\Support\Settings\SettingsRepository;
use App\Support\Storefront\Branding;
use App\Support\Storefront\Navigation;
use App\Support\Storefront\WhatsApp;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Events\ConnectionEstablished;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class KosarServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(LiveWriteGuard::class);
        $this->app->singleton(SettingsRepository::class);
        $this->app->singleton(WordPressPasswordHasher::class);
    }

    public function boot(): void
    {
        Auth::provider('customer-eloquent', function ($app): CustomerUserProvider {
            return new CustomerUserProvider($app['hash'], $app->make(WordPressPasswordHasher::class));
        });

        $this->protectReadOnlyConnections();
        $this->shareStorefrontLayout();

        // N+1 sorgular ve fillable disi alanlar sessizce gecmesin;
        // uretimde istek kirilmasin diye yalnizca yerelde zorunlu.
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());
    }

    /**
     * Vitrin iskeleti her sayfada menu, kategori agaci ve WhatsApp adresini bekler.
     */
    private function shareStorefrontLayout(): void
    {
        View::composer(['site.layouts.app', 'site.home', 'site.product'], function ($view): void {
            $navigation = $this->app->make(Navigation::class);

            $view->with([
                'headerMenu' => $navigation->menu('header'),
                'footerMenu' => $navigation->menu('footer'),
                'legalMenu' => $navigation->legalItems(),
                'catalogTree' => $navigation->catalogTree(),
                'whatsappUrl' => WhatsApp::url(config('kosar.storefront.whatsapp_greeting')),
                'cartCount' => $this->app->make(CartManager::class)->itemCount(),
                'logoUrl' => Branding::logoUrl(),
                'logoText' => Branding::logoText(),
                'faviconUrl' => Branding::faviconUrl(),
                'paymentIcons' => Branding::paymentIconUrls(),
            ]);
        });
    }

    /**
     * Yapilandirmada read_only isaretli her baglantiya yazma bariyeri takar.
     */
    private function protectReadOnlyConnections(): void
    {
        Event::listen(ConnectionEstablished::class, static function (ConnectionEstablished $event): void {
            if ($event->connection->getConfig('read_only') === true) {
                ReadOnlyConnectionGuard::protect($event->connection);
            }
        });
    }
}
