<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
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
