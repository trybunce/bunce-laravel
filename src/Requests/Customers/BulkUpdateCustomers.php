<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Customers;

use Bunce\Laravel\DataTransferObjects\Customers\BulkUpdateCustomerData;
use Illuminate\Support\Collection;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasJsonBody;

class BulkUpdateCustomers extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::PUT;

    /**
     * @param  Collection<array-key, BulkUpdateCustomerData>  $customers
     */
    public function __construct(
        private readonly Collection $customers,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/customers/bulk-update';
    }

    /**
     * @return array{customers: list<array<string, mixed>>}
     */
    protected function defaultBody(): array
    {
        return [
            'customers' => array_values(
                array_map(fn (BulkUpdateCustomerData $customer): array => $customer->toArray(), $this->customers->all()),
            ),
        ];
    }
}
