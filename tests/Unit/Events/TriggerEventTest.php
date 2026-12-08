<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Customers\CustomerData;
use Bunce\Laravel\DataTransferObjects\Events\TriggerEventData;
use Bunce\Laravel\Requests\Events\TriggerEvent;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

function triggeredBody(TriggerEventData $data): string
{
    $mockClient = new MockClient([
        TriggerEvent::class => MockResponse::make(['success' => true, 'message' => 'Event triggered', 'data' => true], 200),
    ]);

    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $response = $connector->send(new TriggerEvent($data));

    expect($response->getPendingRequest()->getUri()->getPath())->toBe('/v1/events/trigger')
        ->and($response->getRequest()->getMethod())->toBe(Method::POST);

    return (string) $response->getPsrRequest()->getBody();
}

it('posts the event to /events/trigger', function (): void {
    $mockClient = new MockClient([
        TriggerEvent::class => MockResponse::make(['success' => true, 'message' => 'Event triggered', 'data' => true], 200),
    ]);

    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new TriggerEvent(new TriggerEventData(
        eventId: 'e-1',
        email: 'johndoe@example.com',
        customer: new CustomerData(customerId: '7745648734', firstName: 'Zigler'),
        parameters: ['amount' => 20, 'date_purchased' => '2012-09-03T14:30:00Z'],
    )));

    $mockClient->assertSent(function (Request $request, Response $response): bool {
        return $request->getMethod() === Method::POST
            && $response->getPendingRequest()->getUri()->getPath() === '/v1/events/trigger'
            && (string) $response->getPsrRequest()->getBody() === '{"event_id":"e-1","payload":{"amount":20,"date_purchased":"2012-09-03T14:30:00Z","email":"johndoe@example.com","customer":{"customer_id":"7745648734","first_name":"Zigler"}}}';
    });
});

it('sends an empty payload as {}', function (): void {
    expect(triggeredBody(new TriggerEventData('e-1')))->toBe('{"event_id":"e-1","payload":{}}');
});
