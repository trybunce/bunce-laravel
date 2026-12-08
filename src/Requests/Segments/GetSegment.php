<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Segments;

use Bunce\Laravel\Support\PathSegment;
use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * Gets one segment (GET /segments/{id}).
 */
class GetSegment extends Request
{
    protected Method $method = Method::GET;

    public function __construct(
        private readonly string $segmentId,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/segments/'.PathSegment::encode($this->segmentId, 'segment ID');
    }
}
