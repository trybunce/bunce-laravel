<?php

declare(strict_types=1);

use Bunce\Laravel\Enums\DeviceType;

it('has the device types of the API', function (): void {
    expect(DeviceType::IOS->value)->toBe('ios')
        ->and(DeviceType::ANDROID->value)->toBe('android')
        ->and(DeviceType::WINDOWS->value)->toBe('windows')
        ->and(array_map(fn (DeviceType $type): string => $type->value, DeviceType::cases()))
        ->toBe(['ios', 'android', 'windows']);
});

it('resolves a device type from its value', function (): void {
    expect(DeviceType::from('ios'))->toBe(DeviceType::IOS)
        ->and(DeviceType::tryFrom('web'))->toBeNull();
});
