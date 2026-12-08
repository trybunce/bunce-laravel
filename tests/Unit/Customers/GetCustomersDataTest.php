<?php

declare(strict_types=1);

use Bunce\Laravel\DataTransferObjects\Customers\GetCustomersData;

it('drops the fields that are null', function (): void {
    expect((new GetCustomersData)->toArray())->toBe([])
        ->and((new GetCustomersData(perPage: 25))->toArray())->toBe(['per_page' => 25]);
});

it('joins the customer IDs and emails with commas', function (): void {
    $data = new GetCustomersData(
        perPage: 10,
        cursor: 'abc',
        customerIds: ['cust_1', 'cust_2'],
        emails: ['ada@example.com', 'alan@example.com'],
    );

    expect($data->toArray())->toBe([
        'per_page' => 10,
        'cursor' => 'abc',
        'customer_ids' => 'cust_1,cust_2',
        'emails' => 'ada@example.com,alan@example.com',
    ]);
});

it('drops an empty list of customer IDs or emails', function (): void {
    expect((new GetCustomersData(customerIds: [], emails: []))->toArray())->toBe([]);
});
