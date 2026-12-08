<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Segments;

use Bunce\Laravel\Support\PathSegment;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasJsonBody;

/**
 * Adds customers to a segment, creating or updating each customer (POST /segments/{id}/customers).
 */
class AddSegmentCustomers extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    /**
     * @param  list<array<string, mixed>>  $customers  the customers, as built by CustomerData::toArray()
     */
    public function __construct(
        private readonly string $segmentId,
        private readonly array $customers,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/segments/'.PathSegment::encode($this->segmentId, 'segment ID').'/customers';
    }

    /**
     * @return array{customers: list<array<string, mixed>>}
     */
    protected function defaultBody(): array
    {
        return ['customers' => $this->customers];
    }
}
