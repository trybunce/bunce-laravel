<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Events;

use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Resources\CursorPage;
use Bunce\Laravel\Resources\Events\Event;
use Bunce\Laravel\Responses\BunceApiResponse;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

class GetEvents extends Request
{
    protected Method $method = Method::GET;

    public function __construct(
        private readonly ?int $perPage = null,
        private readonly ?string $cursor = null,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/events';
    }

    /**
     * @return CursorPage<Event>
     */
    public function createDtoFromResponse(Response $response): CursorPage
    {
        if (! $response instanceof BunceApiResponse) {
            throw new BunceException('The response was not sent through the Bunce connector.');
        }

        return CursorPage::fromResponse($response, Event::fromArray(...));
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
