<?php

declare(strict_types=1);

use Bunce\Laravel\DataTransferObjects\Events\EventParameterData;
use Bunce\Laravel\Enums\EventParameterType;

it('converts an enum parameter type to the API shape', function (): void {
    $parameter = new EventParameterData('amount', EventParameterType::NUMERIC, false);

    expect($parameter->toArray())->toBe(['name' => 'amount', 'type' => 'numeric', 'required' => false]);
});

it('passes a string parameter type through', function (): void {
    $parameter = new EventParameterData(name: 'email', type: 'text', required: true);

    expect($parameter->type)->toBe('text')
        ->and($parameter->toArray())->toBe(['name' => 'email', 'type' => 'text', 'required' => true]);
});
