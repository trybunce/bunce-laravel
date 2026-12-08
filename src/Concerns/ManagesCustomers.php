<?php

declare(strict_types=1);

namespace Bunce\Laravel\Concerns;

use Bunce\Laravel\DataTransferObjects\Customers\BulkUpdateCustomerData;
use Bunce\Laravel\DataTransferObjects\Customers\CreateCustomerData;
use Bunce\Laravel\DataTransferObjects\Customers\DeviceData;
use Bunce\Laravel\DataTransferObjects\Customers\GetCustomersData;
use Bunce\Laravel\DataTransferObjects\Customers\UpdateCustomerData;
use Bunce\Laravel\DataTransferObjects\Customers\UpdateDeviceData;
use Bunce\Laravel\Requests\Customers\BulkCreateCustomers;
use Bunce\Laravel\Requests\Customers\BulkUpdateCustomers;
use Bunce\Laravel\Requests\Customers\CreateCustomer;
use Bunce\Laravel\Requests\Customers\CreateCustomerDevices;
use Bunce\Laravel\Requests\Customers\GetCustomer;
use Bunce\Laravel\Requests\Customers\GetCustomerDevices;
use Bunce\Laravel\Requests\Customers\GetCustomers;
use Bunce\Laravel\Requests\Customers\UpdateCustomer;
use Bunce\Laravel\Requests\Customers\UpdateCustomerDevice;
use Bunce\Laravel\Resources\CursorPage;
use Bunce\Laravel\Resources\Customers\Customer;
use Bunce\Laravel\Resources\Customers\Device;
use Bunce\Laravel\Responses\BunceApiResponse;
use Illuminate\Support\Collection;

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

    /**
     * Creates several customers in one request.
     *
     * @param  Collection<array-key, CreateCustomerData>  $customers
     * @return list<Customer>
     */
    public function bulkCreateCustomers(Collection $customers): array
    {
        $request = new BulkCreateCustomers($customers);

        return $request->createDtoFromResponse($this->send($request));
    }

    /**
     * Lists customers one page at a time. Pass the next cursor of a page to read the following page.
     *
     * @return CursorPage<Customer>
     */
    public function getCustomers(?GetCustomersData $query = null): CursorPage
    {
        $request = new GetCustomers($query);

        return $request->createDtoFromResponse($this->send($request));
    }

    /**
     * Gets one customer by its customer ID.
     */
    public function getCustomer(string $customerId): Customer
    {
        $request = new GetCustomer($customerId);

        return $request->createDtoFromResponse($this->send($request));
    }

    /**
     * Updates a customer. Returns whether the API confirmed the update.
     */
    public function updateCustomer(string $customerId, UpdateCustomerData $data): bool
    {
        $response = $this->send(new UpdateCustomer($customerId, $data));

        return $response instanceof BunceApiResponse && $response->success();
    }

    /**
     * Updates several customers in one request. Each item names its customer by customer ID.
     *
     * @param  Collection<array-key, BulkUpdateCustomerData>  $customers
     * @return list<Customer>
     */
    public function bulkUpdateCustomers(Collection $customers): array
    {
        $request = new BulkUpdateCustomers($customers);

        return $request->createDtoFromResponse($this->send($request));
    }

    /**
     * Adds devices (push tokens) to a customer.
     *
     * @param  Collection<array-key, DeviceData>  $devices
     * @return list<Device>
     */
    public function createCustomerDevices(string $customerId, Collection $devices): array
    {
        $request = new CreateCustomerDevices($customerId, $devices);

        return $request->createDtoFromResponse($this->send($request));
    }

    /**
     * Lists the devices (push tokens) of a customer.
     *
     * @return list<Device>
     */
    public function getCustomerDevices(string $customerId): array
    {
        $request = new GetCustomerDevices($customerId);

        return $request->createDtoFromResponse($this->send($request));
    }

    /**
     * Changes the type or the token of one device of a customer. The current device token says which device.
     */
    public function updateCustomerDevice(string $customerId, UpdateDeviceData $data): Device
    {
        $request = new UpdateCustomerDevice($customerId, $data);

        return $request->createDtoFromResponse($this->send($request));
    }
}
