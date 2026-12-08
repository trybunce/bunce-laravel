<?php

declare(strict_types=1);

use Bunce\Laravel\Enums\SegmentType;

it('has the segment types of the API', function (): void {
    expect(SegmentType::AUTOMATIC->value)->toBe('automatic')
        ->and(SegmentType::MANUAL->value)->toBe('manual')
        ->and(array_map(fn (SegmentType $type): string => $type->value, SegmentType::cases()))
        ->toBe(['automatic', 'manual']);
});

it('resolves a segment type from its value', function (): void {
    expect(SegmentType::from('manual'))->toBe(SegmentType::MANUAL)
        ->and(SegmentType::tryFrom('dynamic'))->toBeNull();
});
