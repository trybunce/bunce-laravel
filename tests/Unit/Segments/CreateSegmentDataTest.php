<?php

declare(strict_types=1);

use Bunce\Laravel\DataTransferObjects\Segments\CreateSegmentData;

it('converts every field to the API shape', function (): void {
    $segment = new CreateSegmentData(name: 'VIPs', description: 'Best customers', addAllCustomers: true);

    expect($segment->toArray())->toBe([
        'name' => 'VIPs',
        'description' => 'Best customers',
        'add_all_customers' => true,
    ]);
});

it('drops null fields', function (): void {
    expect((new CreateSegmentData(name: 'VIPs'))->toArray())->toBe(['name' => 'VIPs'])
        ->and((new CreateSegmentData(name: 'VIPs', description: 'Best customers'))->toArray())
        ->toBe(['name' => 'VIPs', 'description' => 'Best customers']);
});

it('keeps fields that are false or empty but not null', function (): void {
    expect((new CreateSegmentData(name: 'VIPs', description: '', addAllCustomers: false))->toArray())
        ->toBe(['name' => 'VIPs', 'description' => '', 'add_all_customers' => false]);
});
