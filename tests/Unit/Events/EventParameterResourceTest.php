<?php

declare(strict_types=1);

use Bunce\Laravel\Enums\EventParameterType;
use Bunce\Laravel\Resources\Events\EventParameter;

it('builds a parameter from the API shape', function (): void {
    $parameter = EventParameter::fromArray(['name' => 'amount', 'type' => 'numeric', 'required' => false]);

    expect($parameter->name)->toBe('amount')
        ->and($parameter->type)->toBe(EventParameterType::NUMERIC)
        ->and($parameter->required)->toBeFalse();
});

it('keeps a parameter type the SDK does not know as a string', function (): void {
    $parameter = EventParameter::fromArray(['name' => 'flag', 'type' => 'boolean', 'required' => true]);

    expect($parameter->type)->toBe('boolean')
        ->and($parameter->required)->toBeTrue();
});

it('tolerates missing keys', function (): void {
    $parameter = EventParameter::fromArray([]);

    expect($parameter->name)->toBe('')
        ->and($parameter->type)->toBe('')
        ->and($parameter->required)->toBeFalse();
});
