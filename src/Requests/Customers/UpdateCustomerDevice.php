<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Customers;

use Bunce\Laravel\DataTransferObjects\Customers\UpdateDeviceData;
use Bunce\Laravel\Requests\Customers\Concerns\ReadsBunceResponse;
use Bunce\Laravel\Resources\Customers\Device;
use Bunce\Laravel\Support\PathSegment;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

class UpdateCustomerDevice extends Request implements HasBody
{
    use HasJsonBody;
    use ReadsBunceResponse;

    protected Method $method = Method::PATCH;

    public function __construct(
        private readonly string $customerId,
        private readonly UpdateDeviceData $data,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/customers/'.PathSegment::encode($this->customerId, 'customer ID').'/devices';
    }

    /**
     * @return array{current_device_token: string, device_type?: string, device_token?: string}
     */
    protected function defaultBody(): array
    {
        return $this->data->toArray();
    }

    public function createDtoFromResponse(Response $response): Device
    {
        return Device::fromArray($this->bunceResponse($response)->dataObject());
    }
}
