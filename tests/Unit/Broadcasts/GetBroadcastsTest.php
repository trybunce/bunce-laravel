<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Requests\Broadcasts\GetBroadcasts;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Response;

it('gets /broadcast with the page size and the cursor', function (): void {
    $mockClient = new MockClient([MockResponse::make(['success' => true, 'data' => []])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new GetBroadcasts(perPage: 50, cursor: 'abc'));

    $mockClient->assertSent(function (GetBroadcasts $request, Response $response): bool {
        $sent = $response->getPsrRequest();

        return $sent->getMethod() === 'GET'
            && $sent->getUri()->getPath() === '/v1/broadcast'
            && $sent->getUri()->getQuery() === 'per_page=50&cursor=abc';
    });
});

it('sends no query by default', function (): void {
    $mockClient = new MockClient([MockResponse::make(['success' => true, 'data' => []])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new GetBroadcasts);

    $mockClient->assertSent(function (GetBroadcasts $request, Response $response): bool {
        $uri = $response->getPsrRequest()->getUri();

        return $uri->getPath() === '/v1/broadcast' && $uri->getQuery() === '';
    });
});
