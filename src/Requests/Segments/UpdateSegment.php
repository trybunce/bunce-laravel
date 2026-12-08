<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Segments;

use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Resources\Segments\Segment;
use Bunce\Laravel\Responses\BunceApiResponse;
use Bunce\Laravel\Support\PathSegment;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

/**
 * Updates a segment (PATCH /segments/{id}).
 */
class UpdateSegment extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::PATCH;

    /**
     * @param  array<string, mixed>  $segment  the body, as built by UpdateSegmentData::toArray()
     */
    public function __construct(
        private readonly string $segmentId,
        private readonly array $segment,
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

    /**
     * @return array<string, mixed>
     */
    protected function defaultBody(): array
    {
        return $this->segment;
    }
}
