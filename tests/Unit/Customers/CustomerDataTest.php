<?php

declare(strict_types=1);

use Bunce\Laravel\DataTransferObjects\Customers\CustomerData;
use Bunce\Laravel\DataTransferObjects\Customers\DeviceData;
use Bunce\Laravel\Enums\DeviceType;

it('converts every field to the API shape', function (): void {
    $customer = new CustomerData(
        customerId: 'cus_1',
        email: 'ada@example.test',
        firstName: 'Ada',
        lastName: 'Lovelace',
        phoneNo: '+2348012345678',
        devices: [new DeviceData(DeviceType::IOS, 'token-1'), new DeviceData('android', 'token-2')],
    );

    expect($customer->toArray())->toBe([
        'customer_id' => 'cus_1',
        'email' => 'ada@example.test',
        'first_name' => 'Ada',
        'last_name' => 'Lovelace',
        'phone_no' => '+2348012345678',
        'devices' => [
            ['device_type' => 'ios', 'device_token' => 'token-1'],
            ['device_type' => 'android', 'device_token' => 'token-2'],
        ],
    ]);
});

it('drops null fields', function (): void {
    expect((new CustomerData(email: 'ada@example.test'))->toArray())->toBe(['email' => 'ada@example.test'])
        ->and((new CustomerData(customerId: 'cus_1', phoneNo: '+2348012345678'))->toArray())
        ->toBe(['customer_id' => 'cus_1', 'phone_no' => '+2348012345678'])
        ->and((new CustomerData)->toArray())->toBe([]);
});

it('keeps fields that are empty but not null', function (): void {
    $customer = new CustomerData(firstName: '', lastName: '0', devices: []);

    expect($customer->toArray())->toBe(['first_name' => '', 'last_name' => '0', 'devices' => []]);
});
