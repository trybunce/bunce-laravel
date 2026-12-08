<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Enums\TemplateChannel;
use Bunce\Laravel\Exceptions\BunceValidationException;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Messaging\GetTemplates;
use Bunce\Laravel\Resources\Messaging\Template;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('gets the transactional templates with the page options as a query', function (): void {
    $mockClient = MockClient::global([
        GetTemplates::class => MockResponse::make(['success' => true, 'data' => [], 'message' => 'Templates fetched.'], 200),
    ]);

    (new BunceConnector)->send(new GetTemplates(perPage: 10, cursor: 'eyJpZCI6MX0'));

    $mockClient->assertSent(function (Request $request, Response $response): bool {
        $uri = $response->getPendingRequest()->getUri();

        return $request->getMethod()->value === 'GET'
            && $uri->getPath() === '/v1/messaging/transactional/templates'
            && $uri->getQuery() === 'per_page=10&cursor=eyJpZCI6MX0'
            && (string) $response->getPsrRequest()->getBody() === '';
    });
});

it('leaves a null page option out of the query', function (): void {
    $mockClient = MockClient::global([
        GetTemplates::class => MockResponse::make(['success' => true, 'data' => []], 200),
    ]);

    $connector = new BunceConnector;
    $connector->send(new GetTemplates(perPage: 5));
    $connector->send(new GetTemplates(cursor: 'next'));

    $queries = array_map(
        fn (Response $response): string => $response->getPendingRequest()->getUri()->getQuery(),
        $mockClient->getRecordedResponses(),
    );

    expect($queries)->toBe(['per_page=5', 'cursor=next']);
});

it('maps the response to a page of Template objects', function (): void {
    MockClient::global([
        GetTemplates::class => MockResponse::make([
            'success' => true,
            'data' => [
                [
                    'id' => '01jkbxtnaf8z5e1k39444m3m6a',
                    'subject' => 'Mobile Verification Code',
                    'message' => 'Your verification code is {{code}}',
                    'channel' => 'sms',
                    'created_at' => '2025-02-05T20:46:34.000000Z',
                    'updated_at' => '2025-02-05T20:46:34.000000Z',
                ],
                [
                    'id' => '01jkbxtnaf8z5e1k39444m3m6b',
                    'subject' => 'Welcome',
                    'message' => 'Hello {{name}}',
                    'channel' => 'email',
                    'created_at' => '2025-02-06T10:00:00.000000Z',
                    'updated_at' => '2025-02-06T10:00:00.000000Z',
                ],
            ],
            'meta' => [
                'has_next_page' => true,
                'has_prev_page' => false,
                'next_page_cursor' => 'cursor-2',
                'prev_page_cursor' => null,
                'per_page' => 2,
            ],
            'message' => 'Templates fetched successfully',
        ], 200),
    ]);

    $request = new GetTemplates(perPage: 2);
    $page = $request->createDtoFromResponse((new BunceConnector)->send($request));

    expect($page)->toHaveCount(2)
        ->and($page->items[0])->toBeInstanceOf(Template::class)
        ->and($page->items[0]->id)->toBe('01jkbxtnaf8z5e1k39444m3m6a')
        ->and($page->items[0]->channel)->toBe(TemplateChannel::SMS)
        ->and($page->items[1]->subject)->toBe('Welcome')
        ->and($page->items[1]->channel)->toBe(TemplateChannel::EMAIL)
        ->and($page->hasNextPage)->toBeTrue()
        ->and($page->hasPrevPage)->toBeFalse()
        ->and($page->nextCursor)->toBe('cursor-2')
        ->and($page->prevCursor)->toBeNull()
        ->and($page->perPage)->toBe(2);
});

it('maps an empty response to an empty page', function (): void {
    MockClient::global([
        GetTemplates::class => MockResponse::make([
            'success' => true,
            'data' => [],
            'meta' => ['has_next_page' => false, 'has_prev_page' => false, 'next_page_cursor' => null, 'prev_page_cursor' => null, 'per_page' => 20],
        ], 200),
    ]);

    $request = new GetTemplates;
    $page = $request->createDtoFromResponse((new BunceConnector)->send($request));

    expect($page)->toHaveCount(0)
        ->and($page->hasNextPage)->toBeFalse()
        ->and($page->perPage)->toBe(20);
});

it('lists templates through the facade', function (): void {
    $mockClient = MockClient::global([
        GetTemplates::class => MockResponse::make([
            'success' => true,
            'data' => [[
                'id' => '01jkbxtnaf8z5e1k39444m3m6a',
                'subject' => 'Welcome',
                'message' => 'Hello {{name}}',
                'channel' => 'email',
                'created_at' => '2025-02-06T10:00:00.000000Z',
                'updated_at' => '2025-02-06T10:00:00.000000Z',
            ]],
            'meta' => ['has_next_page' => true, 'has_prev_page' => true, 'next_page_cursor' => 'next', 'prev_page_cursor' => 'prev', 'per_page' => 1],
        ], 200),
    ]);

    // The facade has no @method lines until the facade task adds them, so Larastan only accepts the root here.
    $connector = Bunce::getFacadeRoot();

    assert($connector instanceof BunceConnector);

    $page = $connector->getTemplates(perPage: 1, cursor: 'current');

    expect($page)->toHaveCount(1)
        ->and($page->items[0]->id)->toBe('01jkbxtnaf8z5e1k39444m3m6a')
        ->and($page->items[0]->channel)->toBe(TemplateChannel::EMAIL)
        ->and($page->nextCursor)->toBe('next')
        ->and($page->prevCursor)->toBe('prev');

    $mockClient->assertSent(
        fn (Request $request, Response $response): bool => $response->getPendingRequest()->getUri()->getQuery() === 'per_page=1&cursor=current',
    );
});

it('throws a validation exception when the template list is rejected', function (): void {
    MockClient::global([
        GetTemplates::class => MockResponse::make([
            'success' => false,
            'message' => 'The per page must be at least 1.',
            'errors' => ['per_page' => ['The per page must be at least 1.']],
        ], 422),
    ]);

    try {
        (new BunceConnector)->getTemplates(perPage: 0);
    } catch (BunceValidationException $exception) {
        expect($exception->getStatusCode())->toBe(422)
            ->and($exception->getErrors())->toBe(['per_page' => ['The per page must be at least 1.']]);

        return;
    }

    throw new RuntimeException('Expected a BunceValidationException.');
});

it('sends no query by default from getTemplates()', function (): void {
    $mockClient = MockClient::global([
        GetTemplates::class => MockResponse::make(['success' => true, 'data' => []], 200),
    ]);

    (new BunceConnector)->getTemplates();

    $mockClient->assertSent(function (Request $request, Response $response): bool {
        $uri = $response->getPendingRequest()->getUri();

        return $uri->getPath() === '/v1/messaging/transactional/templates' && $uri->getQuery() === '';
    });
});
