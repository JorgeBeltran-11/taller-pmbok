<?php

namespace App\Providers;

use App\Monitoring\ConcurrencyTracker;
use Illuminate\Support\ServiceProvider;
use Prometheus\CollectorRegistry;
use Prometheus\Storage\APC;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(
            ConcurrencyTracker::class,
            fn (): ConcurrencyTracker => new ConcurrencyTracker(
                (string) config('observability.apcu_prefix')
            )
        );

        $this->app->singleton(
            CollectorRegistry::class,
            fn (): CollectorRegistry => new CollectorRegistry(
                new APC((string) config('observability.apcu_prefix')),
                false
            )
        );
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
