<?php

declare(strict_types=1);

use Bunce\Laravel\Requests\Messaging\SendEmail;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('sends through the bunce mailer when it is not the default mailer', function (): void {
    config()->set('mail.default', 'log');
    config()->set('mail.from', ['address' => 'hello@example.test', 'name' => 'Example']);

    $mockClient = MockClient::global([
        SendEmail::class => MockResponse::make(['success' => true, 'data' => null], 200),
    ]);

    artisan('bunce:test', ['--no-interaction' => true])
        ->expectsOutputToContain('Test email sent to hello@example.test')
        ->assertExitCode(0);

    $mockClient->assertSentCount(1);
});

it('fails when the bunce mailer is not configured', function (): void {
    config()->set('mail.mailers.bunce', null);
    config()->set('mail.from', ['address' => 'hello@example.test', 'name' => 'Example']);

    $mockClient = MockClient::global([]);

    artisan('bunce:test', ['--no-interaction' => true])
        ->expectsOutputToContain('The bunce mailer is not configured. Add it to the mailers in config/mail.php with the bunce transport.')
        ->assertExitCode(1);

    $mockClient->assertNothingSent();
});

it('fails when no from address is configured', function (): void {
    config()->set('mail.default', 'bunce');
    config()->set('mail.from.address', null);

    artisan('bunce:test')
        ->expectsOutputToContain('No from address is configured')
        ->assertExitCode(1);
});

it('sends a test email to the from address', function (): void {
    config()->set('mail.default', 'bunce');
    config()->set('mail.from', ['address' => 'hello@example.test', 'name' => 'Example']);

    $mockClient = MockClient::global([
        SendEmail::class => MockResponse::make(['success' => true, 'data' => null, 'message' => 'Email message sent successfully'], 200),
    ]);

    artisan('bunce:test', ['--no-interaction' => true])
        ->expectsOutputToContain('Test email sent to hello@example.test')
        ->assertExitCode(0);

    $mockClient->assertSentCount(1);
    $mockClient->assertSent(function (Request $request, Response $response): bool {
        $body = json_decode((string) $response->getPsrRequest()->getBody(), true);

        return is_array($body)
            && $body['sender_email'] === 'hello@example.test'
            && $body['email'] === 'hello@example.test'
            && $body['subject'] === 'Bunce test email'
            && $body['message_type'] === 'transactional'
            && is_string($body['html'])
            && is_string($body['text']);
    });
});

it('sends the test email to the --to address', function (): void {
    config()->set('mail.default', 'bunce');
    config()->set('mail.from', ['address' => 'hello@example.test', 'name' => 'Example']);

    $mockClient = MockClient::global([
        SendEmail::class => MockResponse::make(['success' => true, 'data' => null], 200),
    ]);

    artisan('bunce:test', ['--to' => 'ada@example.test'])
        ->expectsOutputToContain('Test email sent to ada@example.test')
        ->assertExitCode(0);

    $mockClient->assertSent(function (Request $request, Response $response): bool {
        $body = json_decode((string) $response->getPsrRequest()->getBody(), true);

        return is_array($body) && $body['sender_email'] === 'hello@example.test' && $body['email'] === 'ada@example.test';
    });
});

it('asks for the recipient when it runs interactively', function (): void {
    config()->set('mail.default', 'bunce');
    config()->set('mail.from', ['address' => 'hello@example.test', 'name' => 'Example']);

    $mockClient = MockClient::global([
        SendEmail::class => MockResponse::make(['success' => true, 'data' => null], 200),
    ]);

    artisan('bunce:test')
        ->expectsQuestion('Where should the test email be sent?', 'grace@example.test')
        ->expectsOutputToContain('Test email sent to grace@example.test')
        ->assertExitCode(0);

    $mockClient->assertSent(function (Request $request, Response $response): bool {
        $body = json_decode((string) $response->getPsrRequest()->getBody(), true);

        return is_array($body) && $body['email'] === 'grace@example.test';
    });
});

it('does not ask for the recipient when --to is given', function (): void {
    config()->set('mail.default', 'bunce');
    config()->set('mail.from.address', 'hello@example.test');

    MockClient::global([
        SendEmail::class => MockResponse::make(['success' => true, 'data' => null], 200),
    ]);

    artisan('bunce:test', ['--to' => 'ada@example.test'])
        ->doesntExpectOutputToContain('Where should the test email be sent?')
        ->assertExitCode(0);
});

it('rejects an invalid --to address before it sends', function (): void {
    config()->set('mail.default', 'bunce');
    config()->set('mail.from.address', 'hello@example.test');

    $mockClient = MockClient::global([]);

    artisan('bunce:test', ['--to' => 'not-an-address'])
        ->expectsOutputToContain('is not a valid email address')
        ->assertExitCode(1);

    $mockClient->assertNothingSent();
});

it('rejects an invalid answer to the recipient prompt', function (): void {
    config()->set('mail.default', 'bunce');
    config()->set('mail.from.address', 'hello@example.test');

    $mockClient = MockClient::global([]);

    // Under test, Laravel stops a prompt at its first invalid answer instead of asking again.
    artisan('bunce:test')
        ->expectsQuestion('Where should the test email be sent?', 'nope')
        ->expectsOutputToContain('The recipient is not a valid email address.')
        ->assertExitCode(1);

    $mockClient->assertNothingSent();
});

it('rejects a from address that is not valid when it is the recipient', function (): void {
    config()->set('mail.default', 'bunce');
    config()->set('mail.from.address', 'broken');

    artisan('bunce:test', ['--no-interaction' => true])
        ->expectsOutputToContain('is not a valid email address')
        ->assertExitCode(1);
});

it('prints the message of a failed send without a trace', function (): void {
    config()->set('mail.default', 'bunce');
    config()->set('mail.from.address', 'hello@example.test');

    MockClient::global([
        SendEmail::class => MockResponse::make(['success' => false, 'message' => 'The sender domain is not verified.'], 422),
    ]);

    artisan('bunce:test', ['--no-interaction' => true])
        ->expectsOutputToContain('Failed to send the test email: The sender domain is not verified.')
        ->doesntExpectOutputToContain('Stack trace')
        ->doesntExpectOutputToContain('.php')
        ->assertExitCode(1);
});

it('keeps the secret key out of the output of a failed send', function (): void {
    config()->set('mail.default', 'bunce');
    config()->set('mail.from.address', 'hello@example.test');

    MockClient::global([
        SendEmail::class => MockResponse::make(['success' => false, 'message' => 'Invalid key'], 401),
    ]);

    artisan('bunce:test', ['--no-interaction' => true])
        ->expectsOutputToContain('Failed to send the test email: Invalid key')
        ->doesntExpectOutputToContain('sk_test_secret')
        ->assertExitCode(1);
});

it('names the missing secret key when the send fails without one', function (): void {
    config()->set('mail.default', 'bunce');
    config()->set('mail.from.address', 'hello@example.test');
    config()->set('bunce.secret_key', null);

    artisan('bunce:test', ['--no-interaction' => true])
        ->expectsOutputToContain('Failed to send the test email: The Bunce secret key is not set.')
        ->assertExitCode(1);
});
