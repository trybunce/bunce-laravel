<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Events\CreateEventData;
use Bunce\Laravel\DataTransferObjects\Events\EventParameterData;
use Bunce\Laravel\DataTransferObjects\Events\TriggerEventData;
use Bunce\Laravel\Enums\EventParameterType;
use Bunce\Laravel\Exceptions\BunceNotFoundException;
use Bunce\Laravel\Exceptions\BunceValidationException;
use Bunce\Laravel\Exceptions\InvalidPathSegmentException;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Events\CreateEvent;
use Bunce\Laravel\Requests\Events\DeleteEvent;
use Bunce\Laravel\Requests\Events\GetEvent;
use Bunce\Laravel\Requests\Events\GetEvents;
use Bunce\Laravel\Requests\Events\TriggerEvent;
use Bunce\Laravel\Resources\CursorPage;
use Bunce\Laravel\Resources\Events\Event;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

/**
 * The connector the facade resolves. The facade documents its methods with @method lines in a later task, so the
 * static analyser cannot resolve a direct Bunce::<method>() call yet.
 */
function eventsConnector(): BunceConnector
{
    $connector = Bunce::getFacadeRoot();

    assert($connector instanceof BunceConnector);

    return $connector;
}

it('creates an event through createEvent()', function (): void {
    MockClient::global([
        CreateEvent::class => MockResponse::make([
            'success' => true,
            'message' => 'Event created successfully',
            'data' => [
                'id' => 'e-1',
                'name' => 'Signed up',
                'description' => 'A user signed up',
                'parameters' => [['name' => 'plan', 'type' => 'text', 'required' => true]],
                'created_at' => '2024-04-02T13:43:49.000000Z',
            ],
        ], 201),
    ]);

    $event = eventsConnector()->createEvent(new CreateEventData(
        'Signed up',
        'A user signed up',
        [new EventParameterData('plan', EventParameterType::TEXT, true)],
    ));

    expect($event)->toBeInstanceOf(Event::class)
        ->and($event->id)->toBe('e-1')
        ->and($event->name)->toBe('Signed up')
        ->and($event->parameters[0]->type)->toBe(EventParameterType::TEXT);

    MockClient::getGlobal()?->assertSentCount(1);
});

it('throws a BunceValidationException when createEvent() fails validation', function (): void {
    MockClient::global([
        CreateEvent::class => MockResponse::make([
            'success' => false,
            'message' => 'Validation failed',
            'errors' => ['name' => ['The name field is required.']],
        ], 422),
    ]);

    try {
        eventsConnector()->createEvent(new CreateEventData('', 'A user signed up', []));
    } catch (BunceValidationException $exception) {
        expect($exception->getStatusCode())->toBe(422)
            ->and($exception->getErrors())->toBe(['name' => ['The name field is required.']]);

        return;
    }

    throw new RuntimeException('Expected a BunceValidationException.');
});

it('lists events through getEvents()', function (): void {
    MockClient::global([
        GetEvents::class => MockResponse::make([
            'success' => true,
            'message' => 'Company events fetched successfully',
            'data' => [
                ['id' => 'e-1', 'name' => 'Signed up', 'description' => 'A user signed up', 'parameters' => []],
            ],
            'meta' => [
                'has_next_page' => true,
                'has_prev_page' => false,
                'next_page_cursor' => 'cursor-2',
                'prev_page_cursor' => null,
                'per_page' => 1,
            ],
        ], 200),
    ]);

    $page = eventsConnector()->getEvents(1, 'cursor-1');

    expect($page)->toBeInstanceOf(CursorPage::class)
        ->and($page)->toHaveCount(1)
        ->and($page->items[0])->toBeInstanceOf(Event::class)
        ->and($page->items[0]->id)->toBe('e-1')
        ->and($page->hasNextPage)->toBeTrue()
        ->and($page->nextCursor)->toBe('cursor-2');

    MockClient::getGlobal()?->assertSent(
        fn (Request $request, Response $response): bool => $response->getPendingRequest()->getUri()->getQuery() === 'per_page=1&cursor=cursor-1',
    );
});

it('throws a BunceValidationException when getEvents() fails validation', function (): void {
    MockClient::global([
        GetEvents::class => MockResponse::make([
            'success' => false,
            'message' => 'Validation failed',
            'errors' => ['per_page' => ['The per page field must not be greater than 100.']],
        ], 422),
    ]);

    eventsConnector()->getEvents(1000);
})->throws(BunceValidationException::class, 'Validation failed');

it('sends no query by default from getEvents()', function (): void {
    MockClient::global([
        GetEvents::class => MockResponse::make(['success' => true, 'message' => 'ok', 'data' => [], 'meta' => []], 200),
    ]);

    $page = eventsConnector()->getEvents();

    expect($page)->toHaveCount(0)
        ->and($page->hasNextPage)->toBeFalse()
        ->and($page->nextCursor)->toBeNull();

    MockClient::getGlobal()?->assertSent(function (Request $request, Response $response): bool {
        $uri = $response->getPendingRequest()->getUri();

        return $uri->getPath() === '/v1/events' && $uri->getQuery() === '';
    });
});

it('gets one event through getEvent()', function (): void {
    MockClient::global([
        GetEvent::class => MockResponse::make([
            'success' => true,
            'message' => 'Event fetched successfully',
            'data' => [
                'id' => 'e-1',
                'name' => 'Signed up',
                'description' => 'A user signed up',
                'parameters' => [['name' => 'plan', 'type' => 'text', 'required' => true]],
                'created_at' => '2024-04-02T13:43:49.000000Z',
            ],
        ], 200),
    ]);

    $event = eventsConnector()->getEvent('e-1');

    expect($event)->toBeInstanceOf(Event::class)
        ->and($event->id)->toBe('e-1')
        ->and($event->parameters[0]->type)->toBe(EventParameterType::TEXT);

    MockClient::getGlobal()?->assertSent(
        fn (Request $request, Response $response): bool => $response->getPendingRequest()->getUri()->getPath() === '/v1/events/e-1',
    );
});

it('throws a BunceNotFoundException when getEvent() finds no event', function (): void {
    MockClient::global([
        GetEvent::class => MockResponse::make(['success' => false, 'message' => 'Event not found'], 404),
    ]);

    eventsConnector()->getEvent('missing');
})->throws(BunceNotFoundException::class, 'Event not found');

it('rejects unsafe IDs in getEvent()', function (string $eventId): void {
    MockClient::global([
        GetEvent::class => MockResponse::make(['success' => true, 'message' => 'ok', 'data' => []], 200),
    ]);

    try {
        eventsConnector()->getEvent($eventId);
    } catch (InvalidPathSegmentException) {
        MockClient::getGlobal()?->assertNothingSent();

        return;
    }

    throw new RuntimeException('Expected an InvalidPathSegmentException.');
})->with(['', ' ', '.', '..', 'a/b']);

it('triggers an event through triggerEvent()', function (): void {
    MockClient::global([
        TriggerEvent::class => MockResponse::make(['success' => true, 'message' => 'Event triggered successfully', 'data' => true], 200),
    ]);

    $triggered = eventsConnector()->triggerEvent(new TriggerEventData('e-1', 'johndoe@example.com', parameters: ['amount' => 20]));

    expect($triggered)->toBeTrue();

    MockClient::getGlobal()?->assertSent(
        fn (Request $request, Response $response): bool => (string) $response->getPsrRequest()->getBody() === '{"event_id":"e-1","payload":{"amount":20,"email":"johndoe@example.com"}}',
    );
});

it('returns false from triggerEvent() when the API does not confirm the trigger', function (): void {
    MockClient::global([
        TriggerEvent::class => MockResponse::make(['success' => false, 'message' => 'Not triggered', 'data' => false], 200),
    ]);

    expect(eventsConnector()->triggerEvent(new TriggerEventData('e-1')))->toBeFalse();
});

it('throws a BunceValidationException when triggerEvent() fails validation', function (): void {
    MockClient::global([
        TriggerEvent::class => MockResponse::make([
            'success' => false,
            'message' => 'Validation failed',
            'errors' => ['payload' => ['The payload must contain an email or a customer.']],
        ], 422),
    ]);

    eventsConnector()->triggerEvent(new TriggerEventData('e-1'));
})->throws(BunceValidationException::class, 'Validation failed');

it('sends an empty payload as {} from triggerEvent()', function (): void {
    MockClient::global([
        TriggerEvent::class => MockResponse::make(['success' => true, 'message' => 'Event triggered successfully', 'data' => true], 200),
    ]);

    expect(eventsConnector()->triggerEvent(new TriggerEventData('e-1')))->toBeTrue();

    MockClient::getGlobal()?->assertSent(
        fn (Request $request, Response $response): bool => (string) $response->getPsrRequest()->getBody() === '{"event_id":"e-1","payload":{}}',
    );
});

it('deletes an event through deleteEvent()', function (): void {
    MockClient::global([
        DeleteEvent::class => MockResponse::make(['success' => true, 'message' => 'Event deleted successfully', 'data' => null], 200),
    ]);

    expect(eventsConnector()->deleteEvent('e-1'))->toBeTrue();

    MockClient::getGlobal()?->assertSent(
        fn (Request $request, Response $response): bool => (string) $response->getPsrRequest()->getBody() === '{"event_id":"e-1"}',
    );
});

it('returns false from deleteEvent() when the API does not confirm the delete', function (): void {
    MockClient::global([
        DeleteEvent::class => MockResponse::make(['success' => false, 'message' => 'Not deleted', 'data' => null], 200),
    ]);

    expect(eventsConnector()->deleteEvent('e-1'))->toBeFalse();
});

it('throws a BunceValidationException when deleteEvent() fails validation', function (): void {
    MockClient::global([
        DeleteEvent::class => MockResponse::make([
            'success' => false,
            'message' => 'Validation failed',
            'errors' => ['event_id' => ['The selected event id is invalid.']],
        ], 422),
    ]);

    eventsConnector()->deleteEvent('missing');
})->throws(BunceValidationException::class, 'Validation failed');
