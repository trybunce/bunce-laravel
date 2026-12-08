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
}
