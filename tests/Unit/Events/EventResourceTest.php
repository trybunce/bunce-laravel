<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Events\CreateEventData;
use Bunce\Laravel\Enums\EventParameterType;
use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Requests\Events\CreateEvent;
use Bunce\Laravel\Resources\Events\Event;
use Bunce\Laravel\Resources\Events\EventParameter;
use Bunce\Laravel\Tests\Support\PlainConnector;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;

it('builds an event from the API shape', function (): void {
    $event = Event::fromArray([
        'id' => '9bb6212d-42f4-446d-8a9c-0436d276ec04',
        'company_id' => 'c-1',
        'name' => 'Successful Purchase Event',
        'description' => 'Event to be triggered on User Successful Purchase',
        'parameters' => [
            ['name' => 'email', 'type' => 'text', 'required' => true],
            ['name' => 'amount', 'type' => 'numeric', 'required' => false],
        ],
        'created_at' => '2024-04-02T13:43:49.000000Z',
        'updated_at' => '2024-04-03T10:00:00.000000Z',
    ]);

    expect($event->id)->toBe('9bb6212d-42f4-446d-8a9c-0436d276ec04')
        ->and($event->companyId)->toBe('c-1')
        ->and($event->name)->toBe('Successful Purchase Event')
        ->and($event->description)->toBe('Event to be triggered on User Successful Purchase')
        ->and($event->parameters)->toHaveCount(2)
        ->and($event->parameters[0])->toBeInstanceOf(EventParameter::class)
        ->and($event->parameters[1]->type)->toBe(EventParameterType::NUMERIC)
        ->and($event->createdAt)->toBe('2024-04-02T13:43:49.000000Z')
        ->and($event->updatedAt)->toBe('2024-04-03T10:00:00.000000Z');
});

it('tolerates the optional keys being missing', function (): void {
    $event = Event::fromArray(['id' => 'e-1', 'name' => 'Signed up', 'description' => 'A user signed up']);

    expect($event->companyId)->toBeNull()
        ->and($event->parameters)->toBe([])
        ->and($event->createdAt)->toBeNull()
        ->and($event->updatedAt)->toBeNull();
});

it('rejects an event without an id', function (mixed $id): void {
    Event::fromArray(['id' => $id, 'name' => 'Signed up', 'description' => 'A user signed up']);
})->with(['a missing id' => [null], 'an id that is not a string' => [12]])->throws(BunceException::class, 'The Bunce API event has no id.');

it('maps the CreateEvent response to an Event', function (): void {
    $connector = new BunceConnector;
    $connector->withMockClient(new MockClient([
        CreateEvent::class => MockResponse::make([
            'success' => true,
            'message' => 'Event created successfully',
            'data' => [
                'id' => 'e-1',
                'name' => 'Signed up',
                'description' => 'A user signed up',
                'parameters' => [['name' => 'email', 'type' => 'text', 'required' => true]],
                'created_at' => '2024-04-02T13:43:49.000000Z',
            ],
        ], 201),
    ]));

    $event = $connector->send(new CreateEvent(new CreateEventData('Signed up', 'A user signed up', [])))->dtoOrFail();

    expect($event)->toBeInstanceOf(Event::class);
    assert($event instanceof Event);

    expect($event->id)->toBe('e-1')
        ->and($event->parameters[0]->name)->toBe('email');
});

it('refuses a response that did not come through the Bunce connector', function (): void {
    $response = PlainConnector::respond(['success' => true, 'data' => ['id' => 'e-1']], 200);

    (new CreateEvent(new CreateEventData('Signed up', 'A user signed up', [])))->createDtoFromResponse($response);
})->throws(BunceException::class, 'The response was not sent through the Bunce connector.');
