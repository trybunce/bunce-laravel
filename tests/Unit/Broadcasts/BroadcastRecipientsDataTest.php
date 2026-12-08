<?php

declare(strict_types=1);

use Bunce\Laravel\DataTransferObjects\Broadcasts\BroadcastRecipientsData;
use Bunce\Laravel\DataTransferObjects\Customers\CustomerData;
use Bunce\Laravel\Enums\RecipientType;

it('converts customer recipients to the API shape', function (): void {
    $recipients = new BroadcastRecipientsData(
        type: RecipientType::CUSTOMER,
        customers: [
            new CustomerData(customerId: 'c-1', email: 'ada@example.com', firstName: 'Ada'),
            new CustomerData(email: 'bob@example.com'),
        ],
    );

    expect($recipients->toArray())->toBe([
        'type' => 'customer',
        'customers' => [
            ['customer_id' => 'c-1', 'email' => 'ada@example.com', 'first_name' => 'Ada'],
            ['email' => 'bob@example.com'],
        ],
    ]);
});

it('converts segment recipients to the API shape', function (): void {
    $recipients = new BroadcastRecipientsData(type: RecipientType::SEGMENT, segments: ['seg-1', 'seg-2']);

    expect($recipients->toArray())->toBe(['type' => 'segment', 'segments' => ['seg-1', 'seg-2']]);
});

it('leaves out the lists that are null', function (): void {
    expect((new BroadcastRecipientsData(RecipientType::CUSTOMER))->toArray())->toBe(['type' => 'customer']);
});
