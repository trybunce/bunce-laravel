<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Customers;

use Bunce\Laravel\DataTransferObjects\Customers\CreateCustomerData;
use Bunce\Laravel\Requests\Customers\Concerns\ReadsBunceResponse;
use Bunce\Laravel\Resources\Customers\Customer;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

class CreateCustomer extends Request implements HasBody
{
    use HasJsonBody;
    use ReadsBunceResponse;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly CreateCustomerData $data,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/customers';
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultBody(): array
    {
        return $this->data->toArray();
    }

    public function createDtoFromResponse(Response $response): Customer
    {
        return Customer::fromArray($this->bunceResponse($response)->dataObject());
    }
}
