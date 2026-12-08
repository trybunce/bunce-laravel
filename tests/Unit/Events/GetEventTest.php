<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Requests\Events\GetEvent;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('gets /events/{id}', function (): void {
    $mockClient = new MockClient([
        GetEvent::class => MockResponse::make(['success' => true, 'message' => 'ok', 'data' => []], 200),
    ]);

    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new GetEvent('9bb6212d-42f4-446d-8a9c-0436d276ec04'));

    $mockClient->assertSent(function (Request $request, Response $response): bool {
        $uri = $response->getPendingRequest()->getUri();

        return $request->getMethod() === Method::GET
            && $uri->getPath() === '/v1/events/9bb6212d-42f4-446d-8a9c-0436d276ec04'
            && $uri->getQuery() === ''
            && (string) $response->getPsrRequest()->getBody() === '';
    });
});

it('encodes the event ID in the path', function (): void {
    $mockClient = new MockClient([
        GetEvent::class => MockResponse::make(['success' => true, 'message' => 'ok', 'data' => []], 200),
    ]);

    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new GetEvent('a b@c'));

    $mockClient->assertSent(
        fn (Request $request, Response $response): bool => $response->getPendingRequest()->getUri()->getPath() === '/v1/events/a%20b%40c',
    );
});
