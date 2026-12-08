<?php

declare(strict_types=1);

use Bunce\Laravel\BunceLaravelServiceProvider;
use Bunce\Laravel\Mail\BunceTransport;
use Bunce\Laravel\Requests\Messaging\SendEmail;
use Bunce\Laravel\Tests\Support\ReplyToMail;
use Bunce\Laravel\Tests\Support\WelcomeMail;
use Illuminate\Mail\Message;
use Illuminate\Support\Facades\Mail;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Symfony\Component\Mailer\Exception\TransportException;

it('sends mail through the bunce mailer', function (): void {
    config()->set('mail.mailers.bunce', ['transport' => 'bunce']);
    config()->set('mail.from', ['address' => 'hello@example.test', 'name' => 'Example']);

    $mockClient = MockClient::global([
        SendEmail::class => MockResponse::make(['success' => true, 'data' => null, 'message' => 'Email message sent successfully'], 200),
    ]);

    Mail::mailer('bunce')->html('<p>Hi Ada</p>', function (Message $message): void {
        $message->to('ada@example.test')->subject('Welcome');
    });

    $mockClient->assertSentCount(1);
    $mockClient->assertSent(
        fn (Request $request, Response $response): bool => (string) $response->getPsrRequest()->getBody() === '{"sender_email":"hello@example.test","sender_name":"Example","email":"ada@example.test","message_type":"transactional","subject":"Welcome","html":"<p>Hi Ada<\/p>","variables":{}}'
    );
});

it('builds a BunceTransport for the bunce mailer', function (): void {
    config()->set('mail.mailers.bunce', ['transport' => 'bunce']);

    $transport = Mail::mailer('bunce')->getSymfonyTransport();

    expect($transport)->toBeInstanceOf(BunceTransport::class)
        ->and((string) $transport)->toBe('bunce');
});

it('defines the bunce mailer when the application has not', function (): void {
    expect(config('mail.mailers.bunce'))->toBe(['transport' => 'bunce']);
});

it('keeps a bunce mailer the application configured', function (): void {
    config()->set('mail.mailers.bunce', ['transport' => 'bunce', 'message_type' => 'marketing']);

    (new BunceLaravelServiceProvider(app()))->boot();

    expect(config('mail.mailers.bunce'))->toBe(['transport' => 'bunce', 'message_type' => 'marketing']);
});

it('sends the message type of the mailer config', function (): void {
    config()->set('mail.mailers.bunce', ['transport' => 'bunce', 'message_type' => 'marketing']);
    config()->set('mail.from', ['address' => 'hello@example.test', 'name' => 'Example']);

    $mockClient = MockClient::global([
        SendEmail::class => MockResponse::make(['success' => true, 'data' => null], 200),
    ]);

    Mail::mailer('bunce')->raw('Hi Ada', function (Message $message): void {
        $message->to('ada@example.test')->subject('Offer');
    });

    $mockClient->assertSent(
        fn (Request $request, Response $response): bool => (string) $response->getPsrRequest()->getBody() === '{"sender_email":"hello@example.test","sender_name":"Example","email":"ada@example.test","message_type":"marketing","subject":"Offer","text":"Hi Ada","variables":{}}'
    );
});

it('sends a mailable through the default bunce mailer', function (): void {
    config()->set('mail.default', 'bunce');
    config()->set('mail.from', ['address' => 'hello@example.test', 'name' => 'Example']);

    $mockClient = MockClient::global([
        SendEmail::class => MockResponse::make(['success' => true, 'data' => null], 200),
    ]);

    Mail::to('ada@example.test')->send(new WelcomeMail);

    $mockClient->assertSent(
        fn (Request $request, Response $response): bool => (string) $response->getPsrRequest()->getBody() === '{"sender_email":"hello@example.test","sender_name":"Example","email":"ada@example.test","message_type":"transactional","subject":"Welcome aboard","html":"<p>Welcome, Ada<\/p>","variables":{}}'
    );
});

it('rejects cc, bcc and attachments before any request', function (Closure $configure): void {
    config()->set('mail.default', 'bunce');
    config()->set('mail.from', ['address' => 'hello@example.test', 'name' => 'Example']);

    $mockClient = MockClient::global([
        SendEmail::class => MockResponse::make(['success' => true, 'data' => null], 200),
    ]);

    $thrown = false;

    try {
        Mail::raw('Hi Ada', function (Message $message) use ($configure): void {
            $message->to('ada@example.test')->subject('Welcome');
            $configure($message);
        });
    } catch (TransportException) {
        $thrown = true;
    }

    expect($thrown)->toBeTrue();
    $mockClient->assertNothingSent();
})->with([
    'cc' => [fn (Message $message): Message => $message->cc('grace@example.test')],
    'bcc' => [fn (Message $message): Message => $message->bcc('grace@example.test')],
    'attachment' => [fn (Message $message): Message => $message->attachData('invoice', 'invoice.txt')],
]);

it('throws a TransportException when the API rejects the email', function (): void {
    config()->set('mail.default', 'bunce');
    config()->set('mail.from', ['address' => 'hello@example.test', 'name' => 'Example']);

    MockClient::global([
        SendEmail::class => MockResponse::make(['success' => false, 'message' => 'Sender domain is not verified'], 422),
    ]);

    Mail::to('ada@example.test')->send(new WelcomeMail);
})->throws(TransportException::class, 'Sender domain is not verified');

it('keeps the secret key out of an exception thrown by the mailer', function (): void {
    $previous = ini_set('zend.exception_ignore_args', '0');

    config()->set('mail.default', 'bunce');
    config()->set('mail.from', ['address' => 'hello@example.test', 'name' => 'Example']);

    MockClient::global([
        SendEmail::class => MockResponse::make(['success' => false, 'message' => 'Sender domain is not verified'], 422),
    ]);

    $dump = '';

    try {
        Mail::to('ada@example.test')->send(new WelcomeMail);
    } catch (TransportException $exception) {
        $dump = (string) print_r($exception, true);
    } finally {
        ini_set('zend.exception_ignore_args', (string) $previous);
    }

    expect($dump)->toContain('Sender domain is not verified');
    expect($dump)->not->toContain('sk_test_secret');
});

it('rejects a mailable with a reply-to address before any request', function (): void {
    config()->set('mail.default', 'bunce');
    config()->set('mail.from', ['address' => 'hello@example.test', 'name' => 'Example']);

    $mockClient = MockClient::global([
        SendEmail::class => MockResponse::make(['success' => true, 'data' => null], 200),
    ]);

    $exception = null;

    try {
        Mail::to('ada@example.test')->send(new ReplyToMail);
    } catch (TransportException $caught) {
        $exception = $caught;
    }

    expect($exception)->toBeInstanceOf(TransportException::class)
        ->and($exception?->getMessage())->toBe('The Bunce mailer does not support Reply-To addresses.');
    $mockClient->assertNothingSent();
});
