<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Customers;

use Bunce\Laravel\Resources\Customers\Customer;
use Bunce\Laravel\Responses\BunceApiResponse;
use Bunce\Laravel\Support\PathSegment;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

class GetCustomer extends Request
{
    protected Method $method = Method::GET;

    public function __construct(
        private readonly string $customerId,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/customers/'.PathSegment::encode($this->customerId, 'customer ID');
    }

    public function createDtoFromResponse(Response $response): Customer
    {
        return Customer::fromArray(BunceApiResponse::from($response)->dataObject());
    }
}
