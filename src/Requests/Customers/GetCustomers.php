<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Customers;

use Bunce\Laravel\DataTransferObjects\Customers\GetCustomersData;
use Bunce\Laravel\Requests\Customers\Concerns\ReadsBunceResponse;
use Bunce\Laravel\Resources\CursorPage;
use Bunce\Laravel\Resources\Customers\Customer;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

class GetCustomers extends Request
{
    use ReadsBunceResponse;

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

    /**
     * The API nests this list: the customers and the page meta are both inside `data`.
     *
     * @return CursorPage<Customer>
     */
    public function createDtoFromResponse(Response $response): CursorPage
    {
        return CursorPage::fromResponse(
            $this->bunceResponse($response),
            fn (array $row): Customer => Customer::fromArray($row),
        );
    }
}
