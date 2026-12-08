<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Requests\Events\GetEvent;
use Bunce\Laravel\Resources\Events\Event;
use Bunce\Laravel\Tests\Support\PlainConnector;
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

it('maps the GetEvent response to an Event', function (): void {
    $connector = new BunceConnector;
    $connector->withMockClient(new MockClient([
        GetEvent::class => MockResponse::make([
            'success' => true,
            'message' => 'Event fetched successfully',
            'data' => [
                'id' => 'e-1',
                'company_id' => 'c-1',
                'name' => 'Signed up',
                'description' => 'A user signed up',
                'parameters' => [['name' => 'plan', 'type' => 'text', 'required' => true]],
                'created_at' => '2024-04-02T13:43:49.000000Z',
                'updated_at' => '2024-04-03T10:00:00.000000Z',
            ],
        ], 200),
    ]));

    $request = new GetEvent('e-1');
    $event = $request->createDtoFromResponse($connector->send($request));

    expect($event)->toBeInstanceOf(Event::class)
        ->and($event->id)->toBe('e-1')
        ->and($event->companyId)->toBe('c-1')
        ->and($event->name)->toBe('Signed up')
        ->and($event->parameters)->toHaveCount(1)
        ->and($event->parameters[0]->name)->toBe('plan')
        ->and($event->updatedAt)->toBe('2024-04-03T10:00:00.000000Z');
});

it('refuses a GetEvent response that did not come through the Bunce connector', function (): void {
    (new GetEvent('e-1'))->createDtoFromResponse(PlainConnector::respond(['success' => true, 'data' => []], 200));
})->throws(BunceException::class, 'The response was not sent through the Bunce connector.');
