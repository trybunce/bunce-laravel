<?php

declare(strict_types=1);

use Bunce\Laravel\Tests\Support\AppFiles;

beforeEach(function (): void {
    AppFiles::track(config_path('bunce.php'));
    AppFiles::track(app()->environmentFilePath());
});

afterEach(function (): void {
    AppFiles::restore();
});

it('publishes the config file', function (): void {
    @unlink(config_path('bunce.php'));

    artisan('bunce:install', ['--no-interaction' => true])
        ->expectsOutputToContain('Published config/bunce.php')
        ->assertExitCode(0);

    expect(config_path('bunce.php'))->toBeFile()
        ->and((string) file_get_contents(config_path('bunce.php')))->toContain("'secret_key' => env('BUNCE_SECRET_KEY')");
});
