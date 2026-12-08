<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Broadcasts;

use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Resources\Broadcasts\Broadcast;
use Bunce\Laravel\Responses\BunceApiResponse;
use Bunce\Laravel\Support\PathSegment;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

class GetBroadcast extends Request
{
    protected Method $method = Method::GET;

    public function __construct(private readonly string $broadcastId) {}

    public function resolveEndpoint(): string
    {
        return '/broadcast/'.PathSegment::encode($this->broadcastId, 'broadcast ID');
    }

    public function createDtoFromResponse(Response $response): Broadcast
    {
        if (! $response instanceof BunceApiResponse) {
            throw new BunceException('The response was not sent through the Bunce connector.');
        }

        return Broadcast::fromArray($response->dataObject());
    }
}
