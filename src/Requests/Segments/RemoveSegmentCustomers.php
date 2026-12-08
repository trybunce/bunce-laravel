<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Segments;

use Bunce\Laravel\Support\PathSegment;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasJsonBody;

/**
 * Removes customers from a segment (DELETE /segments/{id}/customers, with a JSON body).
 */
class RemoveSegmentCustomers extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::DELETE;

    /**
     * @param  list<string>  $customers  customer IDs or emails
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
     * @return array{customers: list<string>}
     */
    protected function defaultBody(): array
    {
        return ['customers' => $this->customers];
    }
}
