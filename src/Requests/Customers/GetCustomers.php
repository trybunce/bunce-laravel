<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Customers;

use Bunce\Laravel\DataTransferObjects\Customers\GetCustomersData;
use Saloon\Enums\Method;
use Saloon\Http\Request;

class GetCustomers extends Request
{
    protected Method $method = Method::GET;

    public function __construct(
        private readonly ?GetCustomersData $filters = null,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/customers';
    }

    /**
     * @return array<string, int|string>
     */
    protected function defaultQuery(): array
    {
        return $this->filters?->toArray() ?? [];
    }
}
