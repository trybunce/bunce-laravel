<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Requests\Segments\GetSegments;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('gets /segments with the page and the page size', function (): void {
    $mockClient = new MockClient([MockResponse::make(['success' => true, 'message' => 'Segments', 'data' => []])]);

    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);
    $connector->send(new GetSegments(page: 2, perPage: 10));

    $mockClient->assertSent(function (Request $request, Response $response): bool {
        $uri = $response->getPsrRequest()->getUri();

        return $request instanceof GetSegments
            && $request->getMethod() === Method::GET
            && $uri->getPath() === '/v1/segments'
            && $uri->getQuery() === 'page=2&per_page=10';
    });
});

it('sends only the query values that are set', function (): void {
    $mockClient = new MockClient([
        MockResponse::make(['success' => true, 'data' => []]),
        MockResponse::make(['success' => true, 'data' => []]),
    ]);

    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);
    $connector->send(new GetSegments(page: 3));
    $connector->send(new GetSegments(perPage: 50));

    $queries = array_map(
        fn (Response $response): string => $response->getPsrRequest()->getUri()->getQuery(),
        $mockClient->getRecordedResponses(),
    );

    expect($queries)->toBe(['page=3', 'per_page=50']);
});
