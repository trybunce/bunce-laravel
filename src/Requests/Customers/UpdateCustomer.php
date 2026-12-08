<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Customers;

use Bunce\Laravel\DataTransferObjects\Customers\UpdateCustomerData;
use Bunce\Laravel\Support\PathSegment;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasStringBody;
use stdClass;

class UpdateCustomer extends Request implements HasBody
{
    use HasStringBody;

    protected Method $method = Method::PUT;

    public function __construct(
        private readonly string $customerId,
        private readonly UpdateCustomerData $data,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/customers/'.PathSegment::encode($this->customerId, 'customer ID');
    }

    /**
     * An update without changes is sent as {} (an empty array would encode as []).
     */
    protected function defaultBody(): string
    {
        return json_encode($this->data->toArray() ?: new stdClass, JSON_THROW_ON_ERROR);
    }
}
