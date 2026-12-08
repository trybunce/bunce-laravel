<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Requests\Events\GetEvents;
use Bunce\Laravel\Resources\CursorPage;
use Bunce\Laravel\Resources\Events\Event;
use Bunce\Laravel\Tests\Support\PlainConnector;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('gets /events with the page size and cursor', function (): void {
    $mockClient = new MockClient([
        GetEvents::class => MockResponse::make(['success' => true, 'message' => 'ok', 'data' => []], 200),
    ]);

    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new GetEvents(perPage: 10, cursor: 'abc'));

    $mockClient->assertSent(function (Request $request, Response $response): bool {
        $uri = $response->getPendingRequest()->getUri();

        return $request->getMethod() === Method::GET
            && $uri->getPath() === '/v1/events'
            && $uri->getQuery() === 'per_page=10&cursor=abc'
            && (string) $response->getPsrRequest()->getBody() === '';
    });
});

it('maps the GetEvents response to a page of events', function (): void {
    $connector = new BunceConnector;
    $connector->withMockClient(new MockClient([
        GetEvents::class => MockResponse::make([
            'success' => true,
            'message' => 'Company events fetched successfully',
            'data' => [
                ['id' => 'e-1', 'name' => 'Signed up', 'description' => 'A user signed up', 'parameters' => []],
                ['id' => 'e-2', 'name' => 'Purchased', 'description' => 'A user paid', 'parameters' => [['name' => 'amount', 'type' => 'numeric', 'required' => true]]],
            ],
            'meta' => [
                'has_next_page' => true,
                'has_prev_page' => false,
                'next_page_cursor' => 'cursor-2',
                'prev_page_cursor' => null,
                'per_page' => 2,
            ],
        ], 200),
    ]));

    $request = new GetEvents;
    $page = $request->createDtoFromResponse($connector->send($request));

    expect($page)->toBeInstanceOf(CursorPage::class)
        ->and($page)->toHaveCount(2)
        ->and($page->items[0])->toBeInstanceOf(Event::class)
        ->and($page->items[0]->id)->toBe('e-1')
        ->and($page->items[1]->parameters[0]->name)->toBe('amount')
        ->and($page->hasNextPage)->toBeTrue()
        ->and($page->hasPrevPage)->toBeFalse()
        ->and($page->nextCursor)->toBe('cursor-2')
        ->and($page->prevCursor)->toBeNull()
        ->and($page->perPage)->toBe(2);
});

it('refuses a GetEvents response that did not come through the Bunce connector', function (): void {
    (new GetEvents)->createDtoFromResponse(PlainConnector::respond(['success' => true, 'data' => []], 200));
})->throws(BunceException::class, 'The response was not sent through the Bunce connector.');
