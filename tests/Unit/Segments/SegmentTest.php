<?php

declare(strict_types=1);

use Bunce\Laravel\Enums\SegmentType;
use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Resources\Segments\Segment;

it('maps a full segment', function (): void {
    $segment = Segment::fromArray([
        'id' => '9da67caa-b803-4691-a2b6-bdcd58008aaf',
        'name' => 'My Test Segment',
        'description' => 'API Test Segment',
        'conditions' => ['field' => 'country', 'value' => 'NG'],
        'type' => 'manual',
        'all_customers' => 0,
        'customers_count' => 12,
        'created_at' => '2024-12-05 08:30:16',
        'updated_at' => '2024-12-06 09:00:00',
    ]);

    expect($segment->id)->toBe('9da67caa-b803-4691-a2b6-bdcd58008aaf')
        ->and($segment->name)->toBe('My Test Segment')
        ->and($segment->description)->toBe('API Test Segment')
        ->and($segment->conditions)->toBe(['field' => 'country', 'value' => 'NG'])
        ->and($segment->type)->toBe(SegmentType::MANUAL)
        ->and($segment->allCustomers)->toBeFalse()
        ->and($segment->customersCount)->toBe(12)
        ->and($segment->createdAt)->toBe('2024-12-05 08:30:16')
        ->and($segment->updatedAt)->toBe('2024-12-06 09:00:00');
});

it('leaves the optional fields null when the API omits them', function (): void {
    $segment = Segment::fromArray([
        'id' => 'seg_1',
        'name' => 'VIPs',
        'description' => null,
        'conditions' => null,
        'type' => 'automatic',
        'all_customers' => 1,
        'created_at' => '2024-12-05 08:30:16',
    ]);

    expect($segment->description)->toBeNull()
        ->and($segment->conditions)->toBeNull()
        ->and($segment->type)->toBe(SegmentType::AUTOMATIC)
        ->and($segment->customersCount)->toBeNull()
        ->and($segment->updatedAt)->toBeNull();
});

it('reads all_customers as a boolean', function (): void {
    $base = ['id' => 'seg_1', 'name' => 'VIPs', 'type' => 'manual'];

    expect(Segment::fromArray($base + ['all_customers' => 1])->allCustomers)->toBeTrue()
        ->and(Segment::fromArray($base + ['all_customers' => 0])->allCustomers)->toBeFalse()
        ->and(Segment::fromArray($base + ['all_customers' => true])->allCustomers)->toBeTrue()
        ->and(Segment::fromArray($base + ['all_customers' => false])->allCustomers)->toBeFalse()
        ->and(Segment::fromArray($base)->allCustomers)->toBeFalse();
});

it('keeps a segment type it does not know as a string', function (): void {
    $segment = Segment::fromArray(['id' => 'seg_1', 'name' => 'VIPs', 'type' => 'dynamic', 'all_customers' => 0]);

    expect($segment->type)->toBe('dynamic');
});

it('rejects a segment without an id', function (): void {
    Segment::fromArray(['name' => 'VIPs']);
})->throws(BunceException::class, 'The Bunce API segment has no id.');

it('rejects a segment without a name', function (): void {
    Segment::fromArray(['id' => 'seg_1']);
})->throws(BunceException::class, 'The Bunce API segment has no name.');
