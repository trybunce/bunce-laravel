<?php

declare(strict_types=1);

use Bunce\Laravel\Requests\Messaging\SendEmail;
use Bunce\Laravel\Tests\Support\AppFiles;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

beforeEach(function (): void {
    AppFiles::track(config_path('bunce.php'));
    AppFiles::track(app()->environmentFilePath());
});

afterEach(function (): void {
    AppFiles::restore();
});

it('publishes the config file', function (): void {
    @unlink(config_path('bunce.php'));

    artisan('bunce:install', ['--key' => 'sk_test_abc', '--no-interaction' => true])
        ->expectsOutputToContain('Published config/bunce.php')
        ->assertExitCode(0);

    expect(config_path('bunce.php'))->toBeFile()
        ->and((string) file_get_contents(config_path('bunce.php')))->toContain("'secret_key' => env('BUNCE_SECRET_KEY')");
});

it('leaves a config file that exists when the overwrite is declined', function (): void {
    file_put_contents(config_path('bunce.php'), "<?php\n\nreturn ['mine' => true];\n");

    artisan('bunce:install', ['--key' => 'sk_test_abc'])
        ->expectsConfirmation('config/bunce.php already exists. Do you want to overwrite it?', 'no')
        ->expectsConfirmation('Do you want to send your mail through Bunce (set MAIL_MAILER=bunce)?', 'no')
        ->expectsOutputToContain('Kept your config/bunce.php.')
        ->assertExitCode(0);

    expect((string) file_get_contents(config_path('bunce.php')))->toBe("<?php\n\nreturn ['mine' => true];\n");
});

it('leaves a config file that exists when it runs without interaction', function (): void {
    file_put_contents(config_path('bunce.php'), "<?php\n\nreturn ['mine' => true];\n");

    artisan('bunce:install', ['--key' => 'sk_test_abc', '--no-interaction' => true])
        ->expectsOutputToContain('Kept your config/bunce.php.')
        ->assertExitCode(0);

    expect((string) file_get_contents(config_path('bunce.php')))->toBe("<?php\n\nreturn ['mine' => true];\n");
});

it('overwrites a config file that exists when the overwrite is confirmed', function (): void {
    file_put_contents(config_path('bunce.php'), "<?php\n\nreturn ['mine' => true];\n");

    artisan('bunce:install', ['--key' => 'sk_test_abc'])
        ->expectsConfirmation('config/bunce.php already exists. Do you want to overwrite it?', 'yes')
        ->expectsConfirmation('Do you want to send your mail through Bunce (set MAIL_MAILER=bunce)?', 'no')
        ->expectsOutputToContain('Published config/bunce.php')
        ->assertExitCode(0);

    expect((string) file_get_contents(config_path('bunce.php')))->toContain("'secret_key' => env('BUNCE_SECRET_KEY')");
});

it('writes the --key option to the .env file without printing it', function (): void {
    file_put_contents(app()->environmentFilePath(), "APP_NAME=Example\n");

    artisan('bunce:install', ['--key' => 'sk_test_abc123', '--no-interaction' => true])
        ->expectsOutputToContain('Saved BUNCE_SECRET_KEY to .env.')
        ->doesntExpectOutputToContain('sk_test_abc123')
        ->assertExitCode(0);

    expect((string) file_get_contents(app()->environmentFilePath()))->toBe("APP_NAME=Example\nBUNCE_SECRET_KEY=sk_test_abc123\n");
});

it('creates the .env file when the application has none', function (): void {
    @unlink(app()->environmentFilePath());

    artisan('bunce:install', ['--key' => 'sk_test_abc123', '--no-interaction' => true])
        ->assertExitCode(0);

    expect((string) file_get_contents(app()->environmentFilePath()))->toBe("BUNCE_SECRET_KEY=sk_test_abc123\n");
});

it('replaces the secret key that the .env file already has', function (): void {
    file_put_contents(app()->environmentFilePath(), "APP_NAME=Example\nBUNCE_SECRET_KEY=sk_test_old\nAPP_ENV=local\n");

    artisan('bunce:install', ['--key' => 'sk_test_new', '--no-interaction' => true])
        ->assertExitCode(0);

    expect((string) file_get_contents(app()->environmentFilePath()))->toBe("APP_NAME=Example\nBUNCE_SECRET_KEY=sk_test_new\nAPP_ENV=local\n");
});

it('asks for the secret key with a hidden prompt', function (): void {
    file_put_contents(app()->environmentFilePath(), "APP_NAME=Example\n");

    artisan('bunce:install')
        ->expectsQuestion('Enter your Bunce secret key', 'sk_test_prompted')
        ->expectsConfirmation('Do you want to send your mail through Bunce (set MAIL_MAILER=bunce)?', 'no')
        ->expectsOutputToContain('Saved BUNCE_SECRET_KEY to .env.')
        ->doesntExpectOutputToContain('sk_test_prompted')
        ->assertExitCode(0);

    expect((string) file_get_contents(app()->environmentFilePath()))->toBe("APP_NAME=Example\nBUNCE_SECRET_KEY=sk_test_prompted\n");
});

it('does not ask for the secret key when --key is given', function (): void {
    artisan('bunce:install', ['--key' => 'sk_test_abc'])
        ->doesntExpectOutputToContain('Enter your Bunce secret key')
        ->expectsConfirmation('Do you want to send your mail through Bunce (set MAIL_MAILER=bunce)?', 'no')
        ->assertExitCode(0);
});

it('fails without interaction when no --key is given', function (): void {
    @unlink(config_path('bunce.php'));
    file_put_contents(app()->environmentFilePath(), "APP_NAME=Example\n");

    artisan('bunce:install', ['--no-interaction' => true])
        ->expectsOutputToContain('Pass your secret key with --key when you run without interaction.')
        ->assertExitCode(1);

    expect(config_path('bunce.php'))->not->toBeFile()
        ->and((string) file_get_contents(app()->environmentFilePath()))->toBe("APP_NAME=Example\n");
});

it('rejects an unusable --key before it changes anything', function (string $key, string $message): void {
    @unlink(config_path('bunce.php'));
    file_put_contents(app()->environmentFilePath(), "APP_NAME=Example\n");

    artisan('bunce:install', ['--key' => $key, '--no-interaction' => true])
        ->expectsOutputToContain($message)
        ->doesntExpectOutputToContain('sk_test')
        ->assertExitCode(1);

    expect(config_path('bunce.php'))->not->toBeFile()
        ->and((string) file_get_contents(app()->environmentFilePath()))->toBe("APP_NAME=Example\n");
})->with([
    'empty' => ['', 'The secret key is required.'],
    'blank' => ['   ', 'The secret key is required.'],
    'line break' => ["sk_test_abc\nEVIL=1", 'The secret key must not contain control characters.'],
    'tab' => ["sk_test\tabc", 'The secret key must not contain control characters.'],
]);

it('trims the --key option', function (): void {
    artisan('bunce:install', ['--key' => '  sk_test_abc  ', '--no-interaction' => true])
        ->assertExitCode(0);

    expect((string) file_get_contents(app()->environmentFilePath()))->toContain("BUNCE_SECRET_KEY=sk_test_abc\n");
});

it('rejects an invalid answer to the secret key prompt', function (string $answer, string $message): void {
    file_put_contents(app()->environmentFilePath(), "APP_NAME=Example\n");

    artisan('bunce:install')
        ->expectsQuestion('Enter your Bunce secret key', $answer)
        ->expectsOutputToContain($message)
        ->assertExitCode(1);

    expect((string) file_get_contents(app()->environmentFilePath()))->toBe("APP_NAME=Example\n");
})->with([
    'empty' => ['', 'Required.'],
    'blank' => ['   ', 'The secret key is required.'],
    'control character' => ["sk\x07key", 'The secret key must not contain control characters.'],
]);

it('fails with a clear message when the .env file cannot be written', function (): void {
    @unlink(app()->environmentFilePath());
    mkdir(app()->environmentFilePath());

    artisan('bunce:install', ['--key' => 'sk_test_abc', '--no-interaction' => true])
        ->expectsOutputToContain('The environment file could not be written. Add BUNCE_SECRET_KEY to your environment yourself.')
        ->doesntExpectOutputToContain('sk_test_abc')
        ->assertExitCode(1);
});

it('sets MAIL_MAILER=bunce with --mailer', function (): void {
    file_put_contents(app()->environmentFilePath(), "MAIL_MAILER=log\n");

    artisan('bunce:install', ['--key' => 'sk_test_abc', '--mailer' => true, '--no-test' => true, '--no-interaction' => true])
        ->expectsOutputToContain('Saved MAIL_MAILER=bunce to .env.')
        ->assertExitCode(0);

    expect((string) file_get_contents(app()->environmentFilePath()))->toBe("MAIL_MAILER=bunce\nBUNCE_SECRET_KEY=sk_test_abc\n");
});

it('does not touch MAIL_MAILER without --mailer when it runs without interaction', function (): void {
    file_put_contents(app()->environmentFilePath(), "MAIL_MAILER=log\n");

    artisan('bunce:install', ['--key' => 'sk_test_abc', '--no-interaction' => true])
        ->assertExitCode(0);

    expect((string) file_get_contents(app()->environmentFilePath()))->toBe("MAIL_MAILER=log\nBUNCE_SECRET_KEY=sk_test_abc\n");
});

it('sets MAIL_MAILER=bunce when the question is confirmed', function (): void {
    file_put_contents(app()->environmentFilePath(), "MAIL_MAILER=log\n");

    artisan('bunce:install', ['--key' => 'sk_test_abc'])
        ->expectsConfirmation('Do you want to send your mail through Bunce (set MAIL_MAILER=bunce)?', 'yes')
        ->expectsConfirmation('Do you want to send a test email now?', 'no')
        ->expectsOutputToContain('Saved MAIL_MAILER=bunce to .env.')
        ->assertExitCode(0);

    expect((string) file_get_contents(app()->environmentFilePath()))->toBe("MAIL_MAILER=bunce\nBUNCE_SECRET_KEY=sk_test_abc\n");
});

it('leaves MAIL_MAILER alone when the question is declined', function (): void {
    file_put_contents(app()->environmentFilePath(), "MAIL_MAILER=log\n");

    artisan('bunce:install', ['--key' => 'sk_test_abc'])
        ->expectsConfirmation('Do you want to send your mail through Bunce (set MAIL_MAILER=bunce)?', 'no')
        ->assertExitCode(0);

    expect((string) file_get_contents(app()->environmentFilePath()))->toBe("MAIL_MAILER=log\nBUNCE_SECRET_KEY=sk_test_abc\n");
});

it('does not ask about the mailer when --mailer is given', function (): void {
    artisan('bunce:install', ['--key' => 'sk_test_abc', '--mailer' => true, '--no-test' => true])
        ->doesntExpectOutputToContain('Do you want to send your mail through Bunce (set MAIL_MAILER=bunce)?')
        ->assertExitCode(0);
});

it('skips the mailer step with --mailer when bunce already is the default mailer', function (): void {
    config()->set('mail.default', 'bunce');

    artisan('bunce:install', ['--key' => 'sk_test_abc', '--mailer' => true, '--no-test' => true, '--no-interaction' => true])
        ->expectsOutputToContain('MAIL_MAILER is already bunce.')
        ->assertExitCode(0);
});

it('does not ask about the mailer when bunce already is the default mailer', function (): void {
    config()->set('mail.default', 'bunce');

    artisan('bunce:install', ['--key' => 'sk_test_abc', '--no-test' => true])
        ->expectsOutputToContain('MAIL_MAILER is already bunce.')
        ->doesntExpectOutputToContain('Do you want to send your mail through Bunce')
        ->assertExitCode(0);
});

it('sends a test email after the mailer is set', function (): void {
    config()->set('mail.from', ['address' => 'hello@example.test', 'name' => 'Example']);

    $mockClient = MockClient::global([
        SendEmail::class => MockResponse::make(['success' => true, 'data' => null], 200),
    ]);

    artisan('bunce:install', ['--key' => 'sk_test_abc', '--mailer' => true])
        ->expectsConfirmation('Do you want to send a test email now?', 'yes')
        ->expectsQuestion('Where should the test email be sent?', 'ada@example.test')
        ->expectsOutputToContain('Test email sent to ada@example.test')
        ->doesntExpectOutputToContain('sk_test_abc')
        ->assertExitCode(0);

    $mockClient->assertSentCount(1);
    $mockClient->assertSent(fn (Request $request, Response $response): bool => $response->getPendingRequest()->headers()->get('X-Authorization') === 'sk_test_abc');
});

it('sends the test email to the from address with --test when it runs without interaction', function (): void {
    config()->set('mail.from', ['address' => 'hello@example.test', 'name' => 'Example']);

    $mockClient = MockClient::global([
        SendEmail::class => MockResponse::make(['success' => true, 'data' => null], 200),
    ]);

    artisan('bunce:install', ['--key' => 'sk_test_abc', '--mailer' => true, '--test' => true, '--no-interaction' => true])
        ->expectsOutputToContain('Test email sent to hello@example.test')
        ->assertExitCode(0);

    $mockClient->assertSent(function (Request $request, Response $response): bool {
        $body = json_decode((string) $response->getPsrRequest()->getBody(), true);

        return is_array($body) && $body['email'] === 'hello@example.test';
    });
});

it('sends no test email by default when it runs without interaction', function (): void {
    config()->set('mail.from', ['address' => 'hello@example.test', 'name' => 'Example']);

    $mockClient = MockClient::global([]);

    artisan('bunce:install', ['--key' => 'sk_test_abc', '--mailer' => true, '--no-interaction' => true])
        ->expectsOutputToContain('Bunce is installed.')
        ->assertExitCode(0);

    $mockClient->assertNothingSent();
});

it('sends the test email with --test and does not ask', function (): void {
    config()->set('mail.from', ['address' => 'hello@example.test', 'name' => 'Example']);

    $mockClient = MockClient::global([
        SendEmail::class => MockResponse::make(['success' => true, 'data' => null], 200),
    ]);

    artisan('bunce:install', ['--key' => 'sk_test_abc', '--mailer' => true, '--test' => true])
        ->doesntExpectOutputToContain('Do you want to send a test email now?')
        ->expectsQuestion('Where should the test email be sent?', 'ada@example.test')
        ->expectsOutputToContain('Test email sent to ada@example.test')
        ->assertExitCode(0);

    $mockClient->assertSentCount(1);
});

it('sends no test email when it is declined', function (): void {
    $mockClient = MockClient::global([]);

    artisan('bunce:install', ['--key' => 'sk_test_abc', '--mailer' => true])
        ->expectsConfirmation('Do you want to send a test email now?', 'no')
        ->assertExitCode(0);

    $mockClient->assertNothingSent();
});

it('sends no test email with --no-test and does not ask', function (): void {
    $mockClient = MockClient::global([]);

    artisan('bunce:install', ['--key' => 'sk_test_abc', '--mailer' => true, '--no-test' => true])
        ->doesntExpectOutputToContain('Do you want to send a test email now?')
        ->assertExitCode(0);

    $mockClient->assertNothingSent();
});

it('does not offer a test email when bunce is not the mailer', function (): void {
    $mockClient = MockClient::global([]);

    artisan('bunce:install', ['--key' => 'sk_test_abc'])
        ->expectsConfirmation('Do you want to send your mail through Bunce (set MAIL_MAILER=bunce)?', 'no')
        ->doesntExpectOutputToContain('Do you want to send a test email now?')
        ->assertExitCode(0);

    $mockClient->assertNothingSent();
});

it('fails and says what was saved when the test email fails', function (): void {
    config()->set('mail.from', ['address' => 'hello@example.test', 'name' => 'Example']);

    MockClient::global([
        SendEmail::class => MockResponse::make(['success' => false, 'message' => 'The sender domain is not verified.'], 422),
    ]);

    artisan('bunce:install', ['--key' => 'sk_test_abc', '--mailer' => true, '--test' => true, '--no-interaction' => true])
        ->expectsOutputToContain('Failed to send the test email: The sender domain is not verified.')
        ->expectsOutputToContain('Your secret key and mailer are saved. Fix the problem, then run php artisan bunce:test.')
        ->doesntExpectOutputToContain('sk_test_abc')
        ->assertExitCode(1);

    expect((string) file_get_contents(app()->environmentFilePath()))->toContain('BUNCE_SECRET_KEY=sk_test_abc');
});

it('confirms the installation and never prints the secret key', function (): void {
    artisan('bunce:install', ['--key' => 'sk_test_abc', '--no-interaction' => true])
        ->expectsOutputToContain('Bunce is installed.')
        ->doesntExpectOutputToContain('sk_test_abc')
        ->assertExitCode(0);
});

it('warns and sends no test email when the configuration is cached', function (): void {
    $cached = AppFiles::track(app()->getCachedConfigPath());
    file_put_contents($cached, "<?php\n\nreturn [];\n");
    app()->forgetInstance('config_loaded_from_cache');
    config()->set('mail.from', ['address' => 'hello@example.test', 'name' => 'Example']);

    $mockClient = MockClient::global([]);

    artisan('bunce:install', ['--key' => 'sk_test_abc', '--mailer' => true, '--no-interaction' => true])
        ->expectsOutputToContain('Your configuration is cached, so the new values have no effect yet. Run php artisan config:clear (or config:cache again) to load them. No test email was sent.')
        ->doesntExpectOutputToContain('Bunce is installed.')
        ->doesntExpectOutputToContain('sk_test_abc')
        ->assertExitCode(0);

    $mockClient->assertNothingSent();
    expect((string) file_get_contents(app()->environmentFilePath()))->toContain('BUNCE_SECRET_KEY=sk_test_abc');
});

it('fails without overwriting a .env file it cannot read', function (): void {
    $path = app()->environmentFilePath();
    file_put_contents($path, "APP_NAME=Example\nSECRET=keep-me\n");
    chmod($path, 0200);

    try {
        artisan('bunce:install', ['--key' => 'sk_test_abc', '--no-interaction' => true])
            ->expectsOutputToContain('The environment file could not be read.')
            ->doesntExpectOutputToContain('sk_test_abc')
            ->doesntExpectOutputToContain('Stack trace')
            ->assertExitCode(1);
    } finally {
        chmod($path, 0600);
    }

    expect((string) file_get_contents($path))->toBe("APP_NAME=Example\nSECRET=keep-me\n");
})->skip(fn (): bool => function_exists('posix_geteuid') && posix_geteuid() === 0, 'root can read any file');
