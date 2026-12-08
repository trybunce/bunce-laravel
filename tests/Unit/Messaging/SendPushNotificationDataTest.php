<?php

declare(strict_types=1);

use Bunce\Laravel\DataTransferObjects\Customers\CustomerData;
use Bunce\Laravel\DataTransferObjects\Messaging\SendPushNotificationData;
use Bunce\Laravel\Enums\DeviceType;
use Bunce\Laravel\Enums\PushProvider;

it('converts every field to the API shape', function (): void {
    $push = new SendPushNotificationData(
        title: 'Another Event',
        message: 'Push notification from API',
        provider: PushProvider::FIREBASE,
        email: 'ada@example.test',
        customerId: 'cus_1',
        messageType: 'otp',
        deviceToken: 'token-1',
        deviceType: DeviceType::ANDROID,
        customer: new CustomerData(email: 'ada@example.test', firstName: 'Ada'),
    );

    expect($push->toArray())->toBe([
        'title' => 'Another Event',
        'email' => 'ada@example.test',
        'customer_id' => 'cus_1',
        'message' => 'Push notification from API',
        'provider' => 'firebase',
        'message_type' => 'otp',
        'device_token' => 'token-1',
        'device_type' => 'android',
        'customer' => ['email' => 'ada@example.test', 'first_name' => 'Ada'],
    ]);
});

it('uses firebase by default and drops the optional fields that are null', function (): void {
    $push = new SendPushNotificationData(title: 'Hi', message: 'Hello', customerId: 'cus_1');

    expect($push->toArray())->toBe([
        'title' => 'Hi',
        'customer_id' => 'cus_1',
        'message' => 'Hello',
        'provider' => 'firebase',
    ]);
});

it('accepts the provider and the device type as plain strings', function (): void {
    $push = new SendPushNotificationData(title: 'Hi', message: 'Hello', provider: 'firebase', deviceType: 'ios');

    expect($push->toArray())->toMatchArray(['provider' => 'firebase', 'device_type' => 'ios']);
});
