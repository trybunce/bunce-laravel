<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Customers;

use Bunce\Laravel\Resources\Customers\Device;
use Bunce\Laravel\Responses\BunceApiResponse;
use Bunce\Laravel\Support\PathSegment;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

class GetCustomerDevices extends Request
{
    protected Method $method = Method::GET;

    public function __construct(
        private readonly string $customerId,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/customers/'.PathSegment::encode($this->customerId, 'customer ID').'/devices';
    }

    /**
     * @return list<Device>
     */
    public function createDtoFromResponse(Response $response): array
    {
        return array_map(
            fn (array $row): Device => Device::fromArray($row),
            BunceApiResponse::from($response)->dataList(),
        );
    }
}
