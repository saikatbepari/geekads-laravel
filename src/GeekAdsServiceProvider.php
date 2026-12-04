<?php

declare(strict_types=1);

namespace GeekAds\Laravel;

use GeekAds\Laravel\Http\VerifyGeekAdsWebhook;
use GeekAds\Laravel\Notifications\GeekAdsChannel;
use Illuminate\Notifications\ChannelManager;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\ServiceProvider;

class GeekAdsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/geekads.php', 'geekads');

        $this->app->singleton(GeekAdsManager::class, fn ($app) => new GeekAdsManager((array) $app['config']->get('geekads')));
    }

    public function boot(): void
    {
        $this->publishes([__DIR__.'/../config/geekads.php' => config_path('geekads.php')], 'geekads-config');

        Notification::resolved(function (ChannelManager $channels): void {
            $channels->extend('geekads', fn ($app) => $app->make(GeekAdsChannel::class));
        });

        $this->app->afterResolving('router', function (Router $router): void {
            $router->aliasMiddleware('geekads.webhook', VerifyGeekAdsWebhook::class);
        });
    }
}
