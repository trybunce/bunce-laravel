<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Enums\AttributeDataType;
use Bunce\Laravel\Requests\Attributes\GetAttributes;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('gets /attributes with the page size and the cursor', function (): void {
    $mockClient = new MockClient([
        GetAttributes::class => MockResponse::make(['success' => true, 'data' => []]),
    ]);

    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new GetAttributes(perPage: 5, cursor: 'abc=='));

    $mockClient->assertSentCount(1);
    $mockClient->assertSent(fn (Request $request, Response $response): bool => $request->getMethod() === Method::GET
        && $response->getPendingRequest()->getUri()->getPath() === '/v1/attributes'
        && $response->getPendingRequest()->getUri()->getQuery() === 'per_page=5&cursor=abc%3D%3D');
});

it('maps the response to a page of attributes', function (): void {
    $connector = new BunceConnector;
    $connector->withMockClient(new MockClient([
        GetAttributes::class => MockResponse::make([
            'success' => true,
            'data' => [
                ['id' => 'attr_1', 'name' => 'email', 'data_type' => 'text'],
                ['id' => 'attr_2', 'name' => 'Date of Birth', 'data_type' => 'timestamp'],
            ],
            'meta' => [
                'has_next_page' => true,
                'has_prev_page' => false,
                'next_page_cursor' => 'next==',
                'prev_page_cursor' => null,
                'per_page' => 2,
            ],
        ]),
    ]));

    $request = new GetAttributes(perPage: 2);
    $page = $request->createDtoFromResponse($connector->send($request));

    expect($page)->toHaveCount(2)
        ->and($page->items[0]->id)->toBe('attr_1')
        ->and($page->items[0]->dataType)->toBe(AttributeDataType::TEXT)
        ->and($page->items[1]->name)->toBe('Date of Birth')
        ->and($page->items[1]->dataType)->toBe(AttributeDataType::TIMESTAMP)
        ->and($page->hasNextPage)->toBeTrue()
        ->and($page->hasPrevPage)->toBeFalse()
        ->and($page->nextCursor)->toBe('next==')
        ->and($page->prevCursor)->toBeNull()
        ->and($page->perPage)->toBe(2);
});

it('maps an empty response to an empty page', function (): void {
    $connector = new BunceConnector;
    $connector->withMockClient(new MockClient([
        GetAttributes::class => MockResponse::make(['success' => true, 'data' => [], 'meta' => ['has_next_page' => false, 'has_prev_page' => false, 'next_page_cursor' => null, 'prev_page_cursor' => null, 'per_page' => 20]]),
    ]));

    $request = new GetAttributes;
    $page = $request->createDtoFromResponse($connector->send($request));

    expect($page)->toHaveCount(0)
        ->and($page->hasNextPage)->toBeFalse();
});
