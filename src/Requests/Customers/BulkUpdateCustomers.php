<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Customers;

use Bunce\Laravel\DataTransferObjects\Customers\BulkUpdateCustomerData;
use Bunce\Laravel\Requests\Customers\Concerns\ReadsBunceResponse;
use Bunce\Laravel\Resources\Customers\Customer;
use Illuminate\Support\Collection;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

class BulkUpdateCustomers extends Request implements HasBody
{
    use HasJsonBody;
    use ReadsBunceResponse;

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

    /**
     * @return list<Customer>
     */
    public function createDtoFromResponse(Response $response): array
    {
        return array_map(
            fn (array $row): Customer => Customer::fromArray($row),
            $this->bunceResponse($response)->dataList(),
        );
    }
}
