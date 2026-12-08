<?php

declare(strict_types=1);

namespace Bunce\Laravel\Concerns;

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Events\CreateEventData;
use Bunce\Laravel\DataTransferObjects\Events\TriggerEventData;
use Bunce\Laravel\Requests\Events\CreateEvent;
use Bunce\Laravel\Requests\Events\DeleteEvent;
use Bunce\Laravel\Requests\Events\GetEvent;
use Bunce\Laravel\Requests\Events\GetEvents;
use Bunce\Laravel\Requests\Events\TriggerEvent;
use Bunce\Laravel\Resources\CursorPage;
use Bunce\Laravel\Resources\Events\Event;

/**
 * Connector methods for the events module: trigger events for customers.
 *
 * @phpstan-require-extends BunceConnector
 */
trait ManagesEvents
{
    /**
     * Creates an event with the parameters its payload can carry.
     */
    public function createEvent(CreateEventData $data): Event
    {
        $request = new CreateEvent($data);

        return $request->createDtoFromResponse($this->send($request));
    }

    /**
     * Lists events, one cursor page at a time. Pass the next cursor of a page to read the following page.
     *
     * @return CursorPage<Event>
     */
    public function getEvents(?int $perPage = null, ?string $cursor = null): CursorPage
    {
        $request = new GetEvents($perPage, $cursor);

        return $request->createDtoFromResponse($this->send($request));
    }

    /**
     * Gets one event by its ID.
     */
    public function getEvent(string $eventId): Event
    {
        $request = new GetEvent($eventId);

        return $request->createDtoFromResponse($this->send($request));
    }

    /**
     * Triggers an event for a customer, with the values of its parameters. Returns whether the API confirmed it.
     */
    public function triggerEvent(TriggerEventData $data): bool
    {
        return $this->sendForSuccess(new TriggerEvent($data));
    }

    /**
     * Deletes an event. Returns whether the API confirmed it.
     */
    public function deleteEvent(string $eventId): bool
    {
        return $this->sendForSuccess(new DeleteEvent($eventId));
    }
}
