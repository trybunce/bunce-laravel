<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Events;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasJsonBody;

class DeleteEvent extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::DELETE;

    public function __construct(
        private readonly string $eventId,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/events';
    }

    /**
     * The API reads the event ID from the body, not from the path.
     *
     * @return array{event_id: string}
     */
    protected function defaultBody(): array
    {
        return ['event_id' => $this->eventId];
    }
}
