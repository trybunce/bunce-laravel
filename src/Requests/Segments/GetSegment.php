<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Segments;

use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Resources\Segments\Segment;
use Bunce\Laravel\Responses\BunceApiResponse;
use Bunce\Laravel\Support\PathSegment;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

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

    public function createDtoFromResponse(Response $response): Segment
    {
        if (! $response instanceof BunceApiResponse) {
            throw new BunceException('The response was not sent by the Bunce connector.');
        }

        return Segment::fromArray($response->dataObject());
    }
}
