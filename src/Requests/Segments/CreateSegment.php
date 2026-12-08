<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Segments;

use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasJsonBody;

/**
 * Creates a segment (POST /segments).
 */
class CreateSegment extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    /**
     * @param  array<string, mixed>  $segment  the body, as built by CreateSegmentData::toArray()
     */
    public function __construct(
        private readonly array $segment,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/segments';
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultBody(): array
    {
        return $this->segment;
    }
}
