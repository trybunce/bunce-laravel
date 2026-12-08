<?php

declare(strict_types=1);

namespace Bunce\Laravel\Facades;

use Bunce\Laravel\BunceConnector;
use Illuminate\Support\Facades\Facade;

/**
 * @method static \Bunce\Laravel\Resources\Customers\Customer createCustomer(\Bunce\Laravel\DataTransferObjects\Customers\CreateCustomerData $data)
 * @method static list<\Bunce\Laravel\Resources\Customers\Customer> bulkCreateCustomers(\Illuminate\Support\Collection<array-key, \Bunce\Laravel\DataTransferObjects\Customers\CreateCustomerData> $customers)
 * @method static \Bunce\Laravel\Resources\CursorPage<\Bunce\Laravel\Resources\Customers\Customer> getCustomers(?\Bunce\Laravel\DataTransferObjects\Customers\GetCustomersData $query = null)
 * @method static \Bunce\Laravel\Resources\Customers\Customer getCustomer(string $customerId)
 * @method static bool updateCustomer(string $customerId, \Bunce\Laravel\DataTransferObjects\Customers\UpdateCustomerData $data)
 * @method static list<\Bunce\Laravel\Resources\Customers\Customer> bulkUpdateCustomers(\Illuminate\Support\Collection<array-key, \Bunce\Laravel\DataTransferObjects\Customers\BulkUpdateCustomerData> $customers)
 * @method static list<\Bunce\Laravel\Resources\Customers\Device> createCustomerDevices(string $customerId, \Illuminate\Support\Collection<array-key, \Bunce\Laravel\DataTransferObjects\Customers\DeviceData> $devices)
 * @method static list<\Bunce\Laravel\Resources\Customers\Device> getCustomerDevices(string $customerId)
 * @method static \Bunce\Laravel\Resources\Customers\Device updateCustomerDevice(string $customerId, \Bunce\Laravel\DataTransferObjects\Customers\UpdateDeviceData $data)
 * @method static \Bunce\Laravel\Resources\Events\Event createEvent(\Bunce\Laravel\DataTransferObjects\Events\CreateEventData $data)
 * @method static \Bunce\Laravel\Resources\CursorPage<\Bunce\Laravel\Resources\Events\Event> getEvents(?int $perPage = null, ?string $cursor = null)
 * @method static \Bunce\Laravel\Resources\Events\Event getEvent(string $eventId)
 * @method static bool triggerEvent(\Bunce\Laravel\DataTransferObjects\Events\TriggerEventData $data)
 * @method static bool deleteEvent(string $eventId)
 *
 * @see BunceConnector
 */
class Bunce extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'bunce';
    }
}
