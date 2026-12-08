<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Attributes;

use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Resources\Attributes\Attribute;
use Bunce\Laravel\Resources\CursorPage;
use Bunce\Laravel\Responses\BunceApiResponse;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

class GetAttributes extends Request
{
    protected Method $method = Method::GET;

    public function __construct(
        private readonly ?int $perPage = null,
        private readonly ?string $cursor = null,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/attributes';
    }

    /**
     * @return CursorPage<Attribute>
     */
    public function createDtoFromResponse(Response $response): CursorPage
    {
        if (! $response instanceof BunceApiResponse) {
            throw new BunceException('The response is not a Bunce API response.');
        }

        return CursorPage::fromResponse($response, fn (array $row): Attribute => Attribute::fromArray($row));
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
