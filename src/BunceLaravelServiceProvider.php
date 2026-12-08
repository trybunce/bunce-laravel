<?php

declare(strict_types=1);

namespace Bunce\Laravel;

use Illuminate\Support\ServiceProvider;

class BunceLaravelServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/bunce.php', 'bunce');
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
