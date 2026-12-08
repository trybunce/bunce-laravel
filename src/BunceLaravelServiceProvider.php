<?php

declare(strict_types=1);

namespace Bunce\Laravel;

use Illuminate\Support\ServiceProvider;

class BunceLaravelServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/bunce.php', 'bunce');

        $this->app->singleton('bunce', fn (): BunceConnector => new BunceConnector);
        $this->app->alias('bunce', BunceConnector::class);
    }

    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/bunce.php' => config_path('bunce.php'),
            ], 'bunce-config');
        }
    }
}
