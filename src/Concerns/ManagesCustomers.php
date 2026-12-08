<?php

declare(strict_types=1);

namespace Bunce\Laravel\Concerns;

use Bunce\Laravel\DataTransferObjects\Customers\CreateCustomerData;
use Bunce\Laravel\Requests\Customers\CreateCustomer;
use Bunce\Laravel\Resources\Customers\Customer;

/**
 * Connector methods for the customers module: create, read, update and delete customers, and manage their devices.
 */
trait ManagesCustomers
{
    /**
     * Creates a customer. The API requires the first name, last name and phone number, and a customer ID or an email.
     */
    public function createCustomer(CreateCustomerData $data): Customer
    {
        $request = new CreateCustomer($data);

        return $request->createDtoFromResponse($this->send($request));
    }
}
