<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Events\CreateEventData;
use Bunce\Laravel\DataTransferObjects\Events\EventParameterData;
use Bunce\Laravel\Enums\EventParameterType;
use Bunce\Laravel\Requests\Events\CreateEvent;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('posts the event to /events', function (): void {
    $mockClient = new MockClient([
        CreateEvent::class => MockResponse::make(['success' => true, 'message' => 'Event created successfully', 'data' => []], 200),
    ]);

    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new CreateEvent(new CreateEventData(
        name: 'Successful Purchase Event',
        description: 'Triggered when a user buys something',
        parameters: [
            new EventParameterData('email', EventParameterType::TEXT, true),
            new EventParameterData('amount', EventParameterType::NUMERIC, false),
        ],
    )));

    $mockClient->assertSent(function (Request $request, Response $response): bool {
        return $request->getMethod() === Method::POST
            && $response->getPendingRequest()->getUri()->getPath() === '/v1/events'
            && (string) $response->getPsrRequest()->getBody() === '{"name":"Successful Purchase Event","description":"Triggered when a user buys something","parameters":[{"name":"email","type":"text","required":true},{"name":"amount","type":"numeric","required":false}]}';
    });
});
