<?php

declare(strict_types=1);

namespace Bunce\Laravel;

use Bunce\Laravel\Console\ImportCustomersCommand;
use Bunce\Laravel\Console\InstallCommand;
use Bunce\Laravel\Console\TestCommand;
use Bunce\Laravel\Mail\BunceTransport;
use Illuminate\Support\Facades\Mail;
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
        if (config('mail.mailers.bunce') === null) {
            config()->set('mail.mailers.bunce', ['transport' => 'bunce']);
        }

        Mail::extend('bunce', fn (array $config = []): BunceTransport => new BunceTransport(
            $this->app->make(BunceConnector::class),
            is_string($config['message_type'] ?? null) ? $config['message_type'] : 'transactional',
        ));

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../config/bunce.php' => config_path('bunce.php'),
            ], 'bunce-config');

            $this->commands([InstallCommand::class, TestCommand::class, ImportCustomersCommand::class]);
        }
    }
}
