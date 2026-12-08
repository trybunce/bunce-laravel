<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Enums\MessageChannel;
use Bunce\Laravel\Exceptions\BunceNotFoundException;
use Bunce\Laravel\Exceptions\InvalidPathSegmentException;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Messaging\GetMessage;
use Bunce\Laravel\Resources\Messaging\Message;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('gets one message from the transactional endpoint', function (): void {
    $mockClient = MockClient::global([
        GetMessage::class => MockResponse::make(['success' => true, 'data' => ['id' => '9c030d4e-b773-4492-8321-aa247abfdc0b']], 200),
    ]);

    (new BunceConnector)->send(new GetMessage('9c030d4e-b773-4492-8321-aa247abfdc0b'));

    $mockClient->assertSent(function (Request $request, Response $response): bool {
        $uri = $response->getPendingRequest()->getUri();

        return $request->getMethod()->value === 'GET'
            && $uri->getPath() === '/v1/messaging/transactional/9c030d4e-b773-4492-8321-aa247abfdc0b'
            && $uri->getQuery() === ''
            && (string) $response->getPsrRequest()->getBody() === '';
    });
});

it('maps the response to a Message', function (): void {
    MockClient::global([
        GetMessage::class => MockResponse::make([
            'success' => true,
            'data' => [
                'id' => '9c030d4e-b773-4492-8321-aa247abfdc0b',
                'channel' => 'email',
                'subject' => 'Reset Password OTP',
                'title' => '',
                'message' => 'Your OTP is 2359',
                'message_type' => null,
                'created_at' => '2024-05-10 19:27:00',
                'total_sent' => 3,
                'total_delivered' => 2,
                'total_failed' => 1,
                'total_complained' => 0,
                'total_bounced' => 0,
            ],
            'message' => 'Transactional message fetched successfully',
        ], 200),
    ]);

    $request = new GetMessage('9c030d4e-b773-4492-8321-aa247abfdc0b');
    $message = $request->createDtoFromResponse((new BunceConnector)->send($request));

    expect($message)->toBeInstanceOf(Message::class)
        ->and($message->id)->toBe('9c030d4e-b773-4492-8321-aa247abfdc0b')
        ->and($message->channel)->toBe(MessageChannel::EMAIL)
        ->and($message->subject)->toBe('Reset Password OTP')
        ->and($message->message)->toBe('Your OTP is 2359')
        ->and($message->messageType)->toBeNull()
        ->and($message->createdAt)->toBe('2024-05-10 19:27:00')
        ->and($message->totalSent)->toBe(3)
        ->and($message->totalDelivered)->toBe(2)
        ->and($message->totalFailed)->toBe(1);
});

it('gets a message through the facade', function (): void {
    $mockClient = MockClient::global([
        GetMessage::class => MockResponse::make([
            'success' => true,
            'data' => [
                'id' => '9c030d4e-b773-4492-8321-aa247abfdc0b',
                'channel' => 'sms',
                'subject' => '',
                'title' => '',
                'message' => 'Your OTP is 8893',
                'message_type' => 'otp',
                'created_at' => '2024-05-12 21:00:46',
                'total_sent' => 1,
                'total_delivered' => 1,
                'total_failed' => 0,
                'total_complained' => 0,
                'total_bounced' => 0,
            ],
        ], 200),
    ]);

    // The facade has no @method lines until the facade task adds them, so Larastan only accepts the root here.
    $connector = Bunce::getFacadeRoot();

    assert($connector instanceof BunceConnector);

    $message = $connector->getMessage('9c030d4e-b773-4492-8321-aa247abfdc0b');

    expect($message->id)->toBe('9c030d4e-b773-4492-8321-aa247abfdc0b')
        ->and($message->channel)->toBe(MessageChannel::SMS)
        ->and($message->messageType)->toBe('otp')
        ->and($message->totalDelivered)->toBe(1);

    $mockClient->assertSent(
        fn (Request $request, Response $response): bool => $response->getPendingRequest()->getUri()->getPath() === '/v1/messaging/transactional/9c030d4e-b773-4492-8321-aa247abfdc0b',
    );
});

it('throws a not found exception when the message does not exist', function (): void {
    MockClient::global([
        GetMessage::class => MockResponse::make(['success' => false, 'message' => 'Transactional message not found'], 404),
    ]);

    try {
        (new BunceConnector)->getMessage('9c030d4e-b773-4492-8321-aa247abfdc0b');
    } catch (BunceNotFoundException $exception) {
        expect($exception->getStatusCode())->toBe(404)
            ->and($exception->getMessage())->toBe('Transactional message not found');

        return;
    }

    throw new RuntimeException('Expected a BunceNotFoundException.');
});

it('rejects unsafe IDs in getMessage()', function (string $messageId): void {
    $mockClient = MockClient::global([
        GetMessage::class => MockResponse::make(['success' => true, 'data' => []], 200),
    ]);

    expect(fn () => (new BunceConnector)->getMessage($messageId))->toThrow(InvalidPathSegmentException::class);

    $mockClient->assertNothingSent();
})->with(['', 'a/b']);

it('encodes a message ID that is safe but has special characters', function (): void {
    $mockClient = MockClient::global([
        GetMessage::class => MockResponse::make(['success' => true, 'data' => ['id' => 'a b@c']], 200),
    ]);

    (new BunceConnector)->getMessage('a b@c');

    $mockClient->assertSent(
        fn (Request $request, Response $response): bool => $response->getPendingRequest()->getUri()->getPath() === '/v1/messaging/transactional/a%20b%40c',
    );
});
