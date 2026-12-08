<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Segments;

use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * Lists segments, one page at a time (GET /segments).
 */
class GetSegments extends Request
{
    protected Method $method = Method::GET;

    public function __construct(
        private readonly ?int $page = null,
        private readonly ?int $perPage = null,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/segments';
    }

    /**
     * @return array<string, int>
     */
    protected function defaultQuery(): array
    {
        return array_filter([
            'page' => $this->page,
            'per_page' => $this->perPage,
        ], fn (?int $value): bool => $value !== null);
    }
}
