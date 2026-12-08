<?php

declare(strict_types=1);

use Bunce\Laravel\DataTransferObjects\Customers\DeviceData;
use Bunce\Laravel\DataTransferObjects\Customers\UpdateCustomerData;
use Bunce\Laravel\Enums\DeviceType;

it('drops the fields that are null', function (): void {
    expect((new UpdateCustomerData)->toArray())->toBe([])
        ->and((new UpdateCustomerData(firstName: 'Ada'))->toArray())->toBe(['first_name' => 'Ada']);
});

it('converts every field to the API shape', function (): void {
    $data = new UpdateCustomerData(
        email: 'ada@example.com',
        firstName: 'Ada',
        lastName: 'Lovelace',
        phoneNo: '+2348012345678',
        devices: [new DeviceData(DeviceType::ANDROID, 'token-1')],
    );

    expect($data->toArray())->toBe([
        'email' => 'ada@example.com',
        'first_name' => 'Ada',
        'last_name' => 'Lovelace',
        'phone_no' => '+2348012345678',
        'devices' => [['device_type' => 'android', 'device_token' => 'token-1']],
    ]);
});
