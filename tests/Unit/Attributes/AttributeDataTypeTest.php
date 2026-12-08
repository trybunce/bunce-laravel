<?php

declare(strict_types=1);

use Bunce\Laravel\Enums\AttributeDataType;

it('has the data types of the API', function (): void {
    expect(AttributeDataType::TEXT->value)->toBe('text')
        ->and(AttributeDataType::TIMESTAMP->value)->toBe('timestamp')
        ->and(AttributeDataType::NUMERIC->value)->toBe('numeric')
        ->and(array_map(fn (AttributeDataType $type): string => $type->value, AttributeDataType::cases()))
        ->toBe(['text', 'timestamp', 'numeric']);
});

it('resolves a data type from its value', function (): void {
    expect(AttributeDataType::from('timestamp'))->toBe(AttributeDataType::TIMESTAMP)
        ->and(AttributeDataType::tryFrom('date'))->toBeNull();
});
