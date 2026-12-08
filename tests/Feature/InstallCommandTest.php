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

it('leaves a config file that exists when the overwrite is declined', function (): void {
    file_put_contents(config_path('bunce.php'), "<?php\n\nreturn ['mine' => true];\n");

    artisan('bunce:install')
        ->expectsConfirmation('config/bunce.php already exists. Do you want to overwrite it?', 'no')
        ->expectsOutputToContain('Kept your config/bunce.php.')
        ->assertExitCode(0);

    expect((string) file_get_contents(config_path('bunce.php')))->toBe("<?php\n\nreturn ['mine' => true];\n");
});

it('leaves a config file that exists when it runs without interaction', function (): void {
    file_put_contents(config_path('bunce.php'), "<?php\n\nreturn ['mine' => true];\n");

    artisan('bunce:install', ['--no-interaction' => true])
        ->expectsOutputToContain('Kept your config/bunce.php.')
        ->assertExitCode(0);

    expect((string) file_get_contents(config_path('bunce.php')))->toBe("<?php\n\nreturn ['mine' => true];\n");
});

it('overwrites a config file that exists when the overwrite is confirmed', function (): void {
    file_put_contents(config_path('bunce.php'), "<?php\n\nreturn ['mine' => true];\n");

    artisan('bunce:install')
        ->expectsConfirmation('config/bunce.php already exists. Do you want to overwrite it?', 'yes')
        ->expectsOutputToContain('Published config/bunce.php')
        ->assertExitCode(0);

    expect((string) file_get_contents(config_path('bunce.php')))->toContain("'secret_key' => env('BUNCE_SECRET_KEY')");
});
