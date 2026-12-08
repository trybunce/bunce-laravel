<?php

declare(strict_types=1);

use Bunce\Laravel\BunceLaravelServiceProvider;
use Illuminate\Support\ServiceProvider;

it('merges the bunce config', function (): void {
    app()->register(BunceLaravelServiceProvider::class);

    expect(config('bunce.base_url'))->toBe('https://api.bunce.so/v1')
        ->and(config('bunce.timeout'))->toBe(30)
        ->and(config('bunce.connect_timeout'))->toBe(10)
        ->and(config('bunce.secret_key'))->toBe('sk_test_secret');
});

it('keeps the values the application already set', function (): void {
    config()->set('bunce.timeout', 5);

    app()->register(BunceLaravelServiceProvider::class);

    expect(config('bunce.timeout'))->toBe(5);
});

it('publishes the config with the bunce-config tag', function (): void {
    app()->register(BunceLaravelServiceProvider::class);

    $paths = ServiceProvider::pathsToPublish(BunceLaravelServiceProvider::class, 'bunce-config');

    expect($paths)->toHaveCount(1)
        ->and(realpath((string) array_key_first($paths)))->toBe(realpath(__DIR__.'/../../config/bunce.php'))
        ->and(array_values($paths))->toBe([config_path('bunce.php')]);
});
