<?php

declare(strict_types=1);

use Bunce\Laravel\DataTransferObjects\Customers\CustomerData;
use Bunce\Laravel\DataTransferObjects\Customers\DeviceData;
use Bunce\Laravel\DataTransferObjects\Events\TriggerEventData;
use Bunce\Laravel\Enums\DeviceType;

it('puts the email and the parameters in the payload', function (): void {
    $data = new TriggerEventData(
        eventId: 'e-1',
        email: 'johndoe@example.com',
        parameters: ['amount' => 20, 'date_purchased' => '2012-09-03T14:30:00Z'],
    );

    expect($data->toArray())->toBe([
        'event_id' => 'e-1',
        'payload' => [
            'amount' => 20,
            'date_purchased' => '2012-09-03T14:30:00Z',
            'email' => 'johndoe@example.com',
        ],
    ]);
});

it('converts the customer to the API shape', function (): void {
    $data = new TriggerEventData(
        eventId: 'e-1',
        customer: new CustomerData(
            customerId: '7745648734',
            firstName: 'Zigler',
            devices: [new DeviceData(DeviceType::IOS, 'token-1')],
        ),
    );

    expect($data->toArray())->toBe([
        'event_id' => 'e-1',
        'payload' => [
            'customer' => [
                'customer_id' => '7745648734',
                'first_name' => 'Zigler',
                'devices' => [['device_type' => 'ios', 'device_token' => 'token-1']],
            ],
        ],
    ]);
});

it('leaves the email and the customer out when they are null', function (): void {
    $data = new TriggerEventData('e-1', parameters: ['amount' => 20]);

    expect($data->toArray()['payload'])->toBe(['amount' => 20]);
});

it('sends an empty payload as an empty object', function (): void {
    $data = new TriggerEventData('e-1');

    expect(json_encode($data->toArray(), JSON_THROW_ON_ERROR))->toBe('{"event_id":"e-1","payload":{}}');
});

it('lets the email property win over a parameter of the same name', function (): void {
    $data = new TriggerEventData(
        eventId: 'e-1',
        email: 'johndoe@example.com',
        parameters: ['email' => 'other@example.com'],
    );

    expect($data->toArray()['payload'])->toBe(['email' => 'johndoe@example.com']);
});

it('keeps an email parameter when the email property is null', function (): void {
    $data = new TriggerEventData('e-1', parameters: ['email' => 'other@example.com']);

    expect($data->toArray()['payload'])->toBe(['email' => 'other@example.com']);
});
