<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Events;

use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Resources\Events\Event;
use Bunce\Laravel\Responses\BunceApiResponse;
use Bunce\Laravel\Support\PathSegment;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

class GetEvent extends Request
{
    protected Method $method = Method::GET;

    public function __construct(
        private readonly string $eventId,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/events/'.PathSegment::encode($this->eventId, 'event ID');
    }

    public function createDtoFromResponse(Response $response): Event
    {
        if (! $response instanceof BunceApiResponse) {
            throw new BunceException('The response was not sent through the Bunce connector.');
        }

        return Event::fromArray($response->dataObject());
    }
}
