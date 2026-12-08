<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Broadcasts;

use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Resources\Broadcasts\Broadcast;
use Bunce\Laravel\Resources\CursorPage;
use Bunce\Laravel\Responses\BunceApiResponse;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

class GetBroadcasts extends Request
{
    protected Method $method = Method::GET;

    public function __construct(
        private readonly ?int $perPage = null,
        private readonly ?string $cursor = null,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/broadcast';
    }

    /**
     * @return CursorPage<Broadcast>
     */
    public function createDtoFromResponse(Response $response): CursorPage
    {
        if (! $response instanceof BunceApiResponse) {
            throw new BunceException('The response was not sent through the Bunce connector.');
        }

        return CursorPage::fromResponse($response, Broadcast::fromArray(...));
    }

    /**
     * @return array<string, int|string>
     */
    protected function defaultQuery(): array
    {
        return array_filter([
            'per_page' => $this->perPage,
            'cursor' => $this->cursor,
        ], fn (int|string|null $value): bool => $value !== null);
    }
}
