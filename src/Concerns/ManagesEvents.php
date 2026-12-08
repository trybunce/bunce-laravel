<?php

declare(strict_types=1);

namespace Bunce\Laravel\Concerns;

use Bunce\Laravel\DataTransferObjects\Events\CreateEventData;
use Bunce\Laravel\Requests\Events\CreateEvent;
use Bunce\Laravel\Requests\Events\GetEvent;
use Bunce\Laravel\Requests\Events\GetEvents;
use Bunce\Laravel\Resources\CursorPage;
use Bunce\Laravel\Resources\Events\Event;

/**
 * Connector methods for the events module: trigger events for customers.
 */
trait ManagesEvents
{
    public function createEvent(CreateEventData $data): Event
    {
        $request = new CreateEvent($data);

        return $request->createDtoFromResponse($this->send($request));
    }

    /**
     * @return CursorPage<Event>
     */
    public function getEvents(?int $perPage = null, ?string $cursor = null): CursorPage
    {
        $request = new GetEvents($perPage, $cursor);

        return $request->createDtoFromResponse($this->send($request));
    }

    public function getEvent(string $eventId): Event
    {
        $request = new GetEvent($eventId);

        return $request->createDtoFromResponse($this->send($request));
    }
}
