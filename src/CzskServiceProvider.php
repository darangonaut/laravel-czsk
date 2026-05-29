<?php

declare(strict_types=1);

namespace Markuska\Czsk;

use Illuminate\Contracts\Cache\Factory as CacheFactory;
use Markuska\Czsk\Lookup\AresClient;
use Markuska\Czsk\Lookup\FinstatClient;
use Markuska\Czsk\Lookup\RpoClient;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class CzskServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('laravel-czsk')
            ->hasConfigFile('czsk')
            ->hasTranslations();
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(AresClient::class, fn ($app): AresClient => new AresClient($app['config']->get('czsk.lookup.ares')));

        $this->app->singleton(FinstatClient::class, fn ($app): FinstatClient => new FinstatClient($app['config']->get('czsk.lookup.finstat')));

        $this->app->singleton(RpoClient::class, fn (): RpoClient => new RpoClient);

        $this->app->singleton(Czsk::class, function ($app): Czsk {
            /** @var CacheFactory $cacheFactory */
            $cacheFactory = $app['cache'];
            $store = $app['config']->get('czsk.lookup.cache.store');

            return new Czsk(
                $app->make(AresClient::class),
                $app->make(FinstatClient::class),
                $app->make(RpoClient::class),
                $cacheFactory->store($store),
                $app['config']->get('czsk'),
            );
        });
    }
}
