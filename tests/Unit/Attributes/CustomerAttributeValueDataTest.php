<?php

declare(strict_types=1);

use Bunce\Laravel\DataTransferObjects\Attributes\CustomerAttributeValueData;
use Bunce\Laravel\DataTransferObjects\Customers\CustomerData;

it('identifies the customer by customer id', function (): void {
    $value = new CustomerAttributeValueData(id: 'attr_1', value: 'Gold', customerId: 'cus_1');

    expect($value->toArray())->toBe(['id' => 'attr_1', 'value' => 'Gold', 'customer_id' => 'cus_1']);
});

it('identifies the customer by email', function (): void {
    $value = new CustomerAttributeValueData(id: 'attr_1', value: 'Gold', customerEmail: 'ada@example.test');

    expect($value->toArray())->toBe(['id' => 'attr_1', 'value' => 'Gold', 'customer_email' => 'ada@example.test']);
});

it('identifies the customer by a customer object', function (): void {
    $value = new CustomerAttributeValueData(
        id: 'attr_1',
        value: '2000-01-31T00:00:00Z',
        customer: new CustomerData(email: 'ada@example.test', firstName: 'Ada'),
    );

    expect($value->toArray())->toBe([
        'id' => 'attr_1',
        'value' => '2000-01-31T00:00:00Z',
        'customer' => ['email' => 'ada@example.test', 'first_name' => 'Ada'],
    ]);
});

it('keeps a value that is empty but not null', function (): void {
    $value = new CustomerAttributeValueData(id: 'attr_1', value: '', customerId: 'cus_1');

    expect($value->toArray())->toBe(['id' => 'attr_1', 'value' => '', 'customer_id' => 'cus_1']);
});

it('needs a customer', function (): void {
    new CustomerAttributeValueData(id: 'attr_1', value: 'Gold');
})->throws(InvalidArgumentException::class, 'Give exactly one of customerId, customerEmail or customer.');

it('rejects more than one way to identify the customer', function (?string $customerId, ?string $customerEmail, ?CustomerData $customer): void {
    new CustomerAttributeValueData('attr_1', 'Gold', $customerId, $customerEmail, $customer);
})->throws(InvalidArgumentException::class, 'Give exactly one of customerId, customerEmail or customer.')->with([
    'id and email' => ['cus_1', 'ada@example.test', null],
    'id and customer' => ['cus_1', null, new CustomerData(email: 'ada@example.test')],
    'email and customer' => [null, 'ada@example.test', new CustomerData(email: 'ada@example.test')],
    'all three' => ['cus_1', 'ada@example.test', new CustomerData(email: 'ada@example.test')],
]);
