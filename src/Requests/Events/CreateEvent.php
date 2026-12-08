<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Events;

use Bunce\Laravel\DataTransferObjects\Events\CreateEventData;
use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Resources\Events\Event;
use Bunce\Laravel\Responses\BunceApiResponse;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

class CreateEvent extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly CreateEventData $data,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/events';
    }

    public function createDtoFromResponse(Response $response): Event
    {
        if (! $response instanceof BunceApiResponse) {
            throw new BunceException('The response was not sent through the Bunce connector.');
        }

        return Event::fromArray($response->dataObject());
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultBody(): array
    {
        return $this->data->toArray();
    }
}
