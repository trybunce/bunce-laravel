<?php

declare(strict_types=1);

namespace Bunce\Laravel\Concerns;

use Bunce\Laravel\DataTransferObjects\Events\CreateEventData;
use Bunce\Laravel\DataTransferObjects\Events\TriggerEventData;
use Bunce\Laravel\Requests\Events\CreateEvent;
use Bunce\Laravel\Requests\Events\DeleteEvent;
use Bunce\Laravel\Requests\Events\GetEvent;
use Bunce\Laravel\Requests\Events\GetEvents;
use Bunce\Laravel\Requests\Events\TriggerEvent;
use Bunce\Laravel\Resources\CursorPage;
use Bunce\Laravel\Resources\Events\Event;
use Bunce\Laravel\Responses\BunceApiResponse;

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

    public function triggerEvent(TriggerEventData $data): bool
    {
        $response = $this->send(new TriggerEvent($data));

        return $response instanceof BunceApiResponse && $response->success();
    }

    public function deleteEvent(string $eventId): bool
    {
        $response = $this->send(new DeleteEvent($eventId));

        return $response instanceof BunceApiResponse && $response->success();
    }
}
