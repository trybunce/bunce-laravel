<?php

declare(strict_types=1);

use Bunce\Laravel\DataTransferObjects\Customers\BulkUpdateCustomerData;
use Bunce\Laravel\DataTransferObjects\Customers\DeviceData;
use Bunce\Laravel\Enums\DeviceType;

it('drops the fields that are null', function (): void {
    expect((new BulkUpdateCustomerData(customerId: 'cust_1'))->toArray())->toBe(['customer_id' => 'cust_1'])
        ->and((new BulkUpdateCustomerData(customerId: 'cust_1', lastName: 'Lovelace'))->toArray())
        ->toBe(['customer_id' => 'cust_1', 'last_name' => 'Lovelace']);
});

it('converts every field to the API shape', function (): void {
    $data = new BulkUpdateCustomerData(
        customerId: 'cust_1',
        email: 'ada@example.com',
        firstName: 'Ada',
        lastName: 'Lovelace',
        phoneNo: '+2348012345678',
        devices: [new DeviceData(DeviceType::WINDOWS, 'token-1')],
    );

    expect($data->toArray())->toBe([
        'customer_id' => 'cust_1',
        'email' => 'ada@example.com',
        'first_name' => 'Ada',
        'last_name' => 'Lovelace',
        'phone_no' => '+2348012345678',
        'devices' => [['device_type' => 'windows', 'device_token' => 'token-1']],
    ]);
});
