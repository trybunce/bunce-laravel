<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Messaging;

use Saloon\Enums\Method;
use Saloon\Http\Request;

class GetTemplates extends Request
{
    protected Method $method = Method::GET;

    public function __construct(
        private readonly ?int $perPage = null,
        private readonly ?string $cursor = null,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/messaging/transactional/templates';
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
