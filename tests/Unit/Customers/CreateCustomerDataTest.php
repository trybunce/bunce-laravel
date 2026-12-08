<?php

declare(strict_types=1);

use Bunce\Laravel\DataTransferObjects\Customers\CreateCustomerData;
use Bunce\Laravel\DataTransferObjects\Customers\DeviceData;
use Bunce\Laravel\Enums\DeviceType;

it('drops the fields that are null', function (): void {
    $data = new CreateCustomerData(firstName: 'Ada', lastName: 'Lovelace', phoneNo: '+2348012345678', email: 'ada@example.com');

    expect($data->toArray())->toBe([
        'email' => 'ada@example.com',
        'first_name' => 'Ada',
        'last_name' => 'Lovelace',
        'phone_no' => '+2348012345678',
    ]);
});

it('converts every field to the API shape', function (): void {
    $data = new CreateCustomerData(
        firstName: 'Ada',
        lastName: 'Lovelace',
        phoneNo: '+2348012345678',
        customerId: 'cust_1',
        email: 'ada@example.com',
        devices: [new DeviceData(DeviceType::IOS, 'token-1'), new DeviceData('android', 'token-2')],
    );

    expect($data->toArray())->toBe([
        'customer_id' => 'cust_1',
        'email' => 'ada@example.com',
        'first_name' => 'Ada',
        'last_name' => 'Lovelace',
        'phone_no' => '+2348012345678',
        'devices' => [
            ['device_type' => 'ios', 'device_token' => 'token-1'],
            ['device_type' => 'android', 'device_token' => 'token-2'],
        ],
    ]);
});

it('keeps an empty device list', function (): void {
    $data = new CreateCustomerData(firstName: 'Ada', lastName: 'Lovelace', phoneNo: '1', customerId: 'cust_1', devices: []);

    expect($data->toArray()['devices'])->toBe([]);
});
