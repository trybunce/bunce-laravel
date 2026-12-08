<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Segments;

use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Resources\Segments\Segment;
use Bunce\Laravel\Responses\BunceApiResponse;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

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
     * The list is plain: GET /segments has no cursor meta.
     *
     * @return list<Segment>
     */
    public function createDtoFromResponse(Response $response): array
    {
        if (! $response instanceof BunceApiResponse) {
            throw new BunceException('The response was not sent by the Bunce connector.');
        }

        return array_map(Segment::fromArray(...), $response->dataList());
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
