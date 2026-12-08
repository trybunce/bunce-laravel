<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Broadcasts;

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
        return Broadcast::fromArray(BunceApiResponse::from($response)->dataObject());
    }
}
