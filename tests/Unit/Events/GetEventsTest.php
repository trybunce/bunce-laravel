<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Requests\Events\GetEvents;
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
