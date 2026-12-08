<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Segments;

use Bunce\Laravel\Support\PathSegment;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasStringBody;

/**
 * Adds every customer to a segment (POST /segments/{id}/all-customers).
 *
 * The API wants an empty JSON object as the body. An empty PHP array would encode as `[]`, so the body is a string.
 */
class AddAllSegmentCustomers extends Request implements HasBody
{
    use HasStringBody;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly string $segmentId,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/segments/'.PathSegment::encode($this->segmentId, 'segment ID').'/all-customers';
    }

    protected function defaultBody(): string
    {
        return '{}';
    }
}
