<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Customers;

use Bunce\Laravel\DataTransferObjects\Customers\UpdateDeviceData;
use Bunce\Laravel\Support\PathSegment;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasJsonBody;

class UpdateCustomerDevice extends Request implements HasBody
{
    use HasJsonBody;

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
}
