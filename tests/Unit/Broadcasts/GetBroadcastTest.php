<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Requests\Broadcasts\GetBroadcast;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Response;

it('gets /broadcast/{id}', function (): void {
    $mockClient = new MockClient([MockResponse::make(['success' => true, 'data' => ['id' => 'b-1']])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new GetBroadcast('9c030d4e-b773-4492-8321-aa247abfdc0b'));

    $mockClient->assertSent(function (GetBroadcast $request, Response $response): bool {
        $sent = $response->getPsrRequest();

        return $sent->getMethod() === 'GET'
            && $sent->getUri()->getPath() === '/v1/broadcast/9c030d4e-b773-4492-8321-aa247abfdc0b'
            && $sent->getUri()->getQuery() === '';
    });
});

it('encodes the broadcast ID in the path', function (): void {
    $mockClient = new MockClient([MockResponse::make(['success' => true, 'data' => ['id' => 'b-1']])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new GetBroadcast('a b@c'));

    $mockClient->assertSent(fn (GetBroadcast $request, Response $response): bool => $response->getPsrRequest()->getUri()->getPath() === '/v1/broadcast/a%20b%40c');
});
