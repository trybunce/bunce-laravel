<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Requests\Messaging\GetMessage;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('gets one message from the transactional endpoint', function (): void {
    $mockClient = MockClient::global([
        GetMessage::class => MockResponse::make(['success' => true, 'data' => ['id' => '9c030d4e-b773-4492-8321-aa247abfdc0b']], 200),
    ]);

    (new BunceConnector)->send(new GetMessage('9c030d4e-b773-4492-8321-aa247abfdc0b'));

    $mockClient->assertSent(function (Request $request, Response $response): bool {
        $uri = $response->getPendingRequest()->getUri();

        return $request->getMethod()->value === 'GET'
            && $uri->getPath() === '/v1/messaging/transactional/9c030d4e-b773-4492-8321-aa247abfdc0b'
            && $uri->getQuery() === ''
            && (string) $response->getPsrRequest()->getBody() === '';
    });
});
