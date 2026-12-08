<?php

declare(strict_types=1);

use Bunce\Laravel\Enums\EventParameterType;

it('has the event parameter types of the API', function (): void {
    expect(EventParameterType::TEXT->value)->toBe('text')
        ->and(EventParameterType::NUMERIC->value)->toBe('numeric')
        ->and(EventParameterType::TIMESTAMP->value)->toBe('timestamp')
        ->and(array_map(fn (EventParameterType $type): string => $type->value, EventParameterType::cases()))
        ->toBe(['text', 'numeric', 'timestamp']);
});

it('resolves an event parameter type from its value', function (): void {
    expect(EventParameterType::from('numeric'))->toBe(EventParameterType::NUMERIC)
        ->and(EventParameterType::tryFrom('boolean'))->toBeNull();
});
