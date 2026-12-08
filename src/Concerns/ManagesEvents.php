<?php

declare(strict_types=1);

namespace Bunce\Laravel\Concerns;

use Bunce\Laravel\DataTransferObjects\Events\CreateEventData;
use Bunce\Laravel\Requests\Events\CreateEvent;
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
}
