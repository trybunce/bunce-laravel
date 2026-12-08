<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Requests\Events\DeleteEvent;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('deletes /events with the event ID in a JSON body', function (): void {
    $mockClient = new MockClient([
        DeleteEvent::class => MockResponse::make(['success' => true, 'message' => 'Event deleted successfully', 'data' => null], 200),
    ]);

    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new DeleteEvent('9bb6212d-42f4-446d-8a9c-0436d276ec04'));

    $mockClient->assertSent(function (Request $request, Response $response): bool {
        $uri = $response->getPendingRequest()->getUri();

        return $request->getMethod() === Method::DELETE
            && $uri->getPath() === '/v1/events'
            && $uri->getQuery() === ''
            && (string) $response->getPsrRequest()->getBody() === '{"event_id":"9bb6212d-42f4-446d-8a9c-0436d276ec04"}'
            && $response->getPsrRequest()->getHeaderLine('Content-Type') === 'application/json';
    });
});
