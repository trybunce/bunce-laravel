<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Customers;

use Bunce\Laravel\DataTransferObjects\Customers\DeviceData;
use Bunce\Laravel\Requests\Customers\Concerns\ReadsBunceResponse;
use Bunce\Laravel\Resources\Customers\Device;
use Bunce\Laravel\Support\PathSegment;
use Illuminate\Support\Collection;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

class CreateCustomerDevices extends Request implements HasBody
{
    use HasJsonBody;
    use ReadsBunceResponse;

    protected Method $method = Method::POST;

    /**
     * @param  Collection<array-key, DeviceData>  $devices
     */
    public function __construct(
        private readonly string $customerId,
        private readonly Collection $devices,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/customers/'.PathSegment::encode($this->customerId, 'customer ID').'/devices';
    }

    /**
     * @return array{devices: list<array{device_type: string, device_token: string}>}
     */
    protected function defaultBody(): array
    {
        return [
            'devices' => array_values(
                array_map(fn (DeviceData $device): array => $device->toArray(), $this->devices->all()),
            ),
        ];
    }

    /**
     * @return list<Device>
     */
    public function createDtoFromResponse(Response $response): array
    {
        return array_map(
            fn (array $row): Device => Device::fromArray($row),
            $this->bunceResponse($response)->dataList(),
        );
    }
}
