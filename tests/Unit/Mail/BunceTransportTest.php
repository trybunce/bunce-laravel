<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Mail\BunceTransport;
use Bunce\Laravel\Requests\Messaging\SendEmail;
use Bunce\Laravel\Tests\Fixtures\EscapedTransferException;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

it('is a Symfony transport named bunce', function (): void {
    $transport = new BunceTransport(new BunceConnector);

    expect($transport)->toBeInstanceOf(AbstractTransport::class)
        ->and((string) $transport)->toBe('bunce');
});

it('posts the email to the Bunce send email endpoint', function (): void {
    $mockClient = MockClient::global([
        SendEmail::class => MockResponse::make(['success' => true, 'data' => null, 'message' => 'Email message sent successfully'], 200),
    ]);

    $email = (new Email)
        ->from(new Address('hello@example.test', 'Example'))
        ->to('ada@example.test')
        ->subject('Welcome')
        ->html('<p>Hi Ada</p>');

    (new BunceTransport(new BunceConnector))->send($email);

    $mockClient->assertSentCount(1);
    $mockClient->assertSent(function (Request $request, Response $response): bool {
        $uri = $response->getPendingRequest()->getUri();

        return $request->getMethod()->value === 'POST'
            && $uri->getPath() === '/v1/messaging/transactional/send/email'
            && (string) $response->getPsrRequest()->getBody() === '{"sender_email":"hello@example.test","sender_name":"Example","email":"ada@example.test","message_type":"transactional","subject":"Welcome","html":"<p>Hi Ada<\/p>","variables":{}}';
    });
});

it('sends one request per To address in order', function (): void {
    $mockClient = MockClient::global([
        SendEmail::class => MockResponse::make(['success' => true, 'data' => null], 200),
    ]);

    $email = (new Email)
        ->from('hello@example.test')
        ->to('ada@example.test', 'grace@example.test')
        ->subject('Welcome')
        ->text('Hi');

    (new BunceTransport(new BunceConnector))->send($email);

    $mockClient->assertSentCount(2);

    $recipients = array_map(function (Response $response): mixed {
        $body = json_decode((string) $response->getPsrRequest()->getBody(), true);

        return is_array($body) ? $body['email'] : null;
    }, $mockClient->getRecordedResponses());

    expect($recipients)->toBe(['ada@example.test', 'grace@example.test']);
});

it('wraps a Bunce API error in a TransportException without chaining it', function (): void {
    MockClient::global([
        SendEmail::class => MockResponse::make(['success' => false, 'message' => 'Sender domain is not verified', 'errors' => ['sender_email' => 'unverified']], 422),
    ]);

    $email = (new Email)->from('hello@example.test')->to('ada@example.test')->subject('Welcome')->html('<p>Hi</p>');

    $exception = null;

    try {
        (new BunceTransport(new BunceConnector))->send($email);
    } catch (TransportException $caught) {
        $exception = $caught;
    }

    expect($exception)->toBeInstanceOf(TransportException::class)
        ->and($exception?->getMessage())->toBe('Sender domain is not verified')
        ->and($exception?->getPrevious())->toBeNull();
});

it('wraps a network failure in a TransportException', function (): void {
    MockClient::global([
        SendEmail::class => MockResponse::make()->throw(new EscapedTransferException('cURL error 6: Could not resolve host', 6)),
    ]);

    $email = (new Email)->from('hello@example.test')->to('ada@example.test')->subject('Welcome')->html('<p>Hi</p>');

    $exception = null;

    try {
        (new BunceTransport(new BunceConnector))->send($email);
    } catch (TransportException $caught) {
        $exception = $caught;
    }

    expect($exception)->toBeInstanceOf(TransportException::class)
        ->and($exception?->getMessage())->toBe('The Bunce API request failed before a complete response was received.')
        ->and($exception?->getPrevious())->toBeNull();
});

it('wraps a body that cannot be encoded as json in a TransportException', function (): void {
    $mockClient = MockClient::global([SendEmail::class => MockResponse::make(['success' => true, 'data' => true])]);

    $email = (new Email)->from('hello@example.test')->to('ada@example.test')->subject('Welcome')->html("<p>\xB1</p>");

    $exception = null;

    try {
        (new BunceTransport(new BunceConnector))->send($email);
    } catch (TransportException $caught) {
        $exception = $caught;
    }

    expect($exception?->getMessage())->toBe('The request body could not be encoded as JSON: Malformed UTF-8 characters, possibly incorrectly encoded')
        ->and($exception?->getPrevious())->toBeNull();
    $mockClient->assertNothingSent();
});

it('wraps a missing secret key in a TransportException', function (): void {
    config()->set('bunce.secret_key', null);

    $email = (new Email)->from('hello@example.test')->to('ada@example.test')->subject('Welcome')->html('<p>Hi</p>');

    (new BunceTransport(new BunceConnector))->send($email);
})->throws(TransportException::class);

it('wraps a rejected secret key in a TransportException', function (): void {
    MockClient::global([
        SendEmail::class => MockResponse::make(['success' => false, 'message' => 'Invalid secret key'], 401),
    ]);

    $email = (new Email)->from('hello@example.test')->to('ada@example.test')->subject('Welcome')->html('<p>Hi</p>');

    (new BunceTransport(new BunceConnector))->send($email);
})->throws(TransportException::class, 'Invalid secret key');

it('throws when the API does not confirm the send', function (): void {
    MockClient::global([
        SendEmail::class => MockResponse::make(['success' => false, 'data' => null, 'message' => 'Not queued'], 200),
    ]);

    $email = (new Email)->from('hello@example.test')->to('ada@example.test')->subject('Welcome')->html('<p>Hi</p>');

    (new BunceTransport(new BunceConnector))->send($email);
})->throws(TransportException::class, 'The Bunce API did not confirm that the email was sent.');

it('stops at the first failed recipient and keeps the earlier sends', function (): void {
    $mockClient = MockClient::global([
        MockResponse::make(['success' => true, 'data' => null], 200),
        MockResponse::make(['success' => false, 'message' => 'Recipient is blocked'], 422),
        MockResponse::make(['success' => true, 'data' => null], 200),
    ]);

    $email = (new Email)
        ->from('hello@example.test')
        ->to('ada@example.test', 'grace@example.test', 'linus@example.test')
        ->subject('Welcome')
        ->html('<p>Hi</p>');

    expect(fn () => (new BunceTransport(new BunceConnector))->send($email))
        ->toThrow(TransportException::class, 'Recipient is blocked');

    $mockClient->assertSentCount(2);
});

it('keeps the secret key out of a dumped TransportException', function (): void {
    $previous = ini_set('zend.exception_ignore_args', '0');

    MockClient::global([
        SendEmail::class => MockResponse::make(['success' => false, 'message' => 'Sender domain is not verified'], 422),
    ]);

    $email = (new Email)->from('hello@example.test')->to('ada@example.test')->subject('Welcome')->html('<p>Hi</p>');

    $dump = '';

    try {
        (new BunceTransport(new BunceConnector))->send($email);
    } catch (TransportException $exception) {
        $dump = (string) print_r($exception, true);
    } finally {
        ini_set('zend.exception_ignore_args', (string) $previous);
    }

    expect($dump)->toContain('Sender domain is not verified');
    expect($dump)->not->toContain('sk_test_secret');
});
