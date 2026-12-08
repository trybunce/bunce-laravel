<?php

declare(strict_types=1);

use Bunce\Laravel\Requests\Messaging\SendEmail;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('fails when bunce is not the default mailer', function (): void {
    config()->set('mail.default', 'log');

    artisan('bunce:test')
        ->expectsOutputToContain('Bunce is not your default mailer')
        ->assertExitCode(1);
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

    artisan('bunce:test')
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
