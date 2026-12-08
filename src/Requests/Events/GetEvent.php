<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Events;

use Bunce\Laravel\Support\PathSegment;
use Saloon\Enums\Method;
use Saloon\Http\Request;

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
}
