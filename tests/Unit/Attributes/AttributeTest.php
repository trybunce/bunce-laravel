<?php

declare(strict_types=1);

use Bunce\Laravel\Enums\AttributeDataType;
use Bunce\Laravel\Resources\Attributes\Attribute;

it('builds an attribute from the API shape', function (): void {
    $attribute = Attribute::fromArray([
        'id' => 'attr_1',
        'name' => 'Date of Birth',
        'data_type' => 'timestamp',
    ]);

    expect($attribute->id)->toBe('attr_1')
        ->and($attribute->name)->toBe('Date of Birth')
        ->and($attribute->dataType)->toBe(AttributeDataType::TIMESTAMP);
});

it('keeps a data type it does not know as a string', function (): void {
    expect(Attribute::fromArray(['id' => 'attr_1', 'name' => 'Admitted', 'data_type' => 'date'])->dataType)->toBe('date');
});

it('reads a missing key as null', function (): void {
    $attribute = Attribute::fromArray([]);

    expect($attribute->id)->toBeNull()
        ->and($attribute->name)->toBeNull()
        ->and($attribute->dataType)->toBeNull();
});

it('reads a value of the wrong type as null', function (): void {
    $attribute = Attribute::fromArray(['id' => 12, 'name' => ['x'], 'data_type' => false]);

    expect($attribute->id)->toBeNull()
        ->and($attribute->name)->toBeNull()
        ->and($attribute->dataType)->toBeNull();
});
