<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Enums\MessageChannel;
use Bunce\Laravel\Exceptions\BunceValidationException;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Messaging\GetMessages;
use Bunce\Laravel\Resources\Messaging\Message;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('gets the transactional messages with the page options as a query', function (): void {
    $mockClient = MockClient::global([
        GetMessages::class => MockResponse::make(['success' => true, 'data' => [], 'message' => 'Transactional Messages fetched successfully'], 200),
    ]);

    (new BunceConnector)->send(new GetMessages(perPage: 10, cursor: 'eyJpZCI6MX0'));

    $mockClient->assertSent(function (Request $request, Response $response): bool {
        $uri = $response->getPendingRequest()->getUri();

        return $request->getMethod()->value === 'GET'
            && $uri->getPath() === '/v1/messaging/transactional'
            && $uri->getQuery() === 'per_page=10&cursor=eyJpZCI6MX0'
            && (string) $response->getPsrRequest()->getBody() === '';
    });
});

it('leaves a null page option out of the query', function (): void {
    $mockClient = MockClient::global([
        GetMessages::class => MockResponse::make(['success' => true, 'data' => []], 200),
    ]);

    $connector = new BunceConnector;
    $connector->send(new GetMessages(perPage: 5));
    $connector->send(new GetMessages(cursor: 'next'));

    $queries = array_map(
        fn (Response $response): string => $response->getPendingRequest()->getUri()->getQuery(),
        $mockClient->getRecordedResponses(),
    );

    expect($queries)->toBe(['per_page=5', 'cursor=next']);
});

it('maps the response to a page of Message objects', function (): void {
    MockClient::global([
        GetMessages::class => MockResponse::make([
            'success' => true,
            'data' => [
                [
                    'id' => '9c030d4e-b773-4492-8321-aa247abfdc0b',
                    'channel' => 'email',
                    'subject' => 'Reset Password OTP',
                    'title' => '',
                    'message' => 'Your OTP is 2359',
                    'message_type' => null,
                    'created_at' => '2024-05-10 19:27:00',
                    'total_sent' => 1,
                    'total_delivered' => 1,
                    'total_failed' => 0,
                    'total_complained' => 0,
                    'total_bounced' => 0,
                ],
                [
                    'id' => '9c0734cf-2288-4a95-a5e8-50ecae912bc9',
                    'channel' => 'sms',
                    'subject' => '',
                    'title' => '',
                    'message' => 'Your OTP is 8893',
                    'message_type' => 'otp',
                    'created_at' => '2024-05-12 21:00:46',
                    'total_sent' => 1,
                    'total_delivered' => 0,
                    'total_failed' => 1,
                    'total_complained' => 0,
                    'total_bounced' => 0,
                ],
            ],
            'meta' => [
                'has_next_page' => true,
                'has_prev_page' => false,
                'next_page_cursor' => 'cursor-2',
                'prev_page_cursor' => null,
                'per_page' => 2,
            ],
            'message' => 'Transactional Messages fetched successfully',
        ], 200),
    ]);

    $request = new GetMessages(perPage: 2);
    $page = $request->createDtoFromResponse((new BunceConnector)->send($request));

    expect($page)->toHaveCount(2)
        ->and($page->items[0])->toBeInstanceOf(Message::class)
        ->and($page->items[0]->id)->toBe('9c030d4e-b773-4492-8321-aa247abfdc0b')
        ->and($page->items[0]->channel)->toBe(MessageChannel::EMAIL)
        ->and($page->items[0]->messageType)->toBeNull()
        ->and($page->items[1]->channel)->toBe(MessageChannel::SMS)
        ->and($page->items[1]->totalFailed)->toBe(1)
        ->and($page->hasNextPage)->toBeTrue()
        ->and($page->hasPrevPage)->toBeFalse()
        ->and($page->nextCursor)->toBe('cursor-2')
        ->and($page->prevCursor)->toBeNull()
        ->and($page->perPage)->toBe(2);
});

it('maps an empty response to an empty page', function (): void {
    MockClient::global([
        GetMessages::class => MockResponse::make([
            'success' => true,
            'data' => [],
            'meta' => ['has_next_page' => false, 'has_prev_page' => false, 'next_page_cursor' => null, 'prev_page_cursor' => null, 'per_page' => 20],
        ], 200),
    ]);

    $request = new GetMessages;
    $page = $request->createDtoFromResponse((new BunceConnector)->send($request));

    expect($page)->toHaveCount(0)
        ->and($page->hasNextPage)->toBeFalse()
        ->and($page->perPage)->toBe(20);
});

it('lists messages through the facade', function (): void {
    $mockClient = MockClient::global([
        GetMessages::class => MockResponse::make([
            'success' => true,
            'data' => [[
                'id' => '9c030d4e-b773-4492-8321-aa247abfdc0b',
                'channel' => 'whatsapp',
                'subject' => '',
                'title' => '',
                'message' => 'Your OTP is 8893',
                'message_type' => null,
                'created_at' => '2024-05-12 21:47:21',
                'total_sent' => 1,
                'total_delivered' => 1,
                'total_failed' => 0,
                'total_complained' => 0,
                'total_bounced' => 0,
            ]],
            'meta' => ['has_next_page' => true, 'has_prev_page' => true, 'next_page_cursor' => 'next', 'prev_page_cursor' => 'prev', 'per_page' => 1],
        ], 200),
    ]);

    // The facade has no @method lines until the facade task adds them, so Larastan only accepts the root here.
    $connector = Bunce::getFacadeRoot();

    assert($connector instanceof BunceConnector);

    $page = $connector->getMessages(perPage: 1, cursor: 'current');

    expect($page)->toHaveCount(1)
        ->and($page->items[0]->id)->toBe('9c030d4e-b773-4492-8321-aa247abfdc0b')
        ->and($page->items[0]->channel)->toBe(MessageChannel::WHATSAPP)
        ->and($page->nextCursor)->toBe('next')
        ->and($page->prevCursor)->toBe('prev');

    $mockClient->assertSent(
        fn (Request $request, Response $response): bool => $response->getPendingRequest()->getUri()->getQuery() === 'per_page=1&cursor=current',
    );
});

it('throws a validation exception when the message list is rejected', function (): void {
    MockClient::global([
        GetMessages::class => MockResponse::make([
            'success' => false,
            'message' => 'The per page must be at least 1.',
            'errors' => ['per_page' => ['The per page must be at least 1.']],
        ], 422),
    ]);

    try {
        (new BunceConnector)->getMessages(perPage: 0);
    } catch (BunceValidationException $exception) {
        expect($exception->getStatusCode())->toBe(422)
            ->and($exception->getErrors())->toBe(['per_page' => ['The per page must be at least 1.']]);

        return;
    }

    throw new RuntimeException('Expected a BunceValidationException.');
});

it('sends no query by default from getMessages()', function (): void {
    $mockClient = MockClient::global([
        GetMessages::class => MockResponse::make(['success' => true, 'data' => []], 200),
    ]);

    (new BunceConnector)->getMessages();

    $mockClient->assertSent(function (Request $request, Response $response): bool {
        $uri = $response->getPendingRequest()->getUri();

        return $uri->getPath() === '/v1/messaging/transactional' && $uri->getQuery() === '';
    });
});
