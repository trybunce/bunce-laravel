<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\BunceLaravelServiceProvider;
use Illuminate\Support\ServiceProvider;

it('is registered by the test case', function (): void {
    expect(app()->getProvider(BunceLaravelServiceProvider::class))->toBeInstanceOf(BunceLaravelServiceProvider::class);
});

it('merges the bunce config without overriding what the application set', function (): void {
    expect(config('bunce.base_url'))->toBe('https://api.bunce.so/v1')
        ->and(config('bunce.timeout'))->toBe(30)
        ->and(config('bunce.connect_timeout'))->toBe(10)
        ->and(config('bunce.secret_key'))->toBe('sk_test_secret');
});

it('publishes the config with the bunce-config tag', function (): void {
    $paths = ServiceProvider::pathsToPublish(BunceLaravelServiceProvider::class, 'bunce-config');

    expect($paths)->toHaveCount(1)
        ->and(realpath((string) array_key_first($paths)))->toBe(realpath(__DIR__.'/../../config/bunce.php'))
        ->and(array_values($paths))->toBe([config_path('bunce.php')]);
});

it('binds the connector as a singleton under both names', function (): void {
    $connector = app(BunceConnector::class);

    expect($connector)->toBeInstanceOf(BunceConnector::class)
        ->and(app(BunceConnector::class))->toBe($connector)
        ->and(app()->make('bunce') === $connector)->toBeTrue();
});
