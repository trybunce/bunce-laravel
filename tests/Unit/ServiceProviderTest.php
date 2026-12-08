<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\BunceLaravelServiceProvider;
use Bunce\Laravel\Console\ImportCustomersCommand;
use Bunce\Laravel\Console\InstallCommand;
use Bunce\Laravel\Console\TestCommand;
use Illuminate\Support\Facades\Artisan;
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

it('registers the artisan commands in the console', function (): void {
    $commands = Artisan::all();

    expect($commands)->toHaveKeys(['bunce:install', 'bunce:test', 'bunce:import-customers'])
        ->and($commands['bunce:install'])->toBeInstanceOf(InstallCommand::class)
        ->and($commands['bunce:test'])->toBeInstanceOf(TestCommand::class)
        ->and($commands['bunce:import-customers'])->toBeInstanceOf(ImportCustomersCommand::class);
});

it('declares the options of the commands', function (): void {
    $commands = Artisan::all();

    expect(array_keys($commands['bunce:install']->getDefinition()->getOptions()))->toContain('key', 'mailer', 'no-test')
        ->and(array_keys($commands['bunce:test']->getDefinition()->getOptions()))->toContain('to')
        ->and(array_keys($commands['bunce:import-customers']->getDefinition()->getOptions()))
        ->toContain('model', 'chunk', 'email-column', 'name-column', 'phone-column', 'id-column')
        ->and($commands['bunce:import-customers']->getDefinition()->getOption('model')->getDefault())->toBe('App\Models\User')
        ->and($commands['bunce:import-customers']->getDefinition()->getOption('chunk')->getDefault())->toBe('500');
});
