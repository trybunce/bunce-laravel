<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Requests\Messaging\GetMessages;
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
