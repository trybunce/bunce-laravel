<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Broadcasts;

use Bunce\Laravel\Support\PathSegment;
use Saloon\Enums\Method;
use Saloon\Http\Request;

class GetBroadcast extends Request
{
    protected Method $method = Method::GET;

    public function __construct(private readonly string $broadcastId) {}

    public function resolveEndpoint(): string
    {
        return '/broadcast/'.PathSegment::encode($this->broadcastId, 'broadcast ID');
    }
}
