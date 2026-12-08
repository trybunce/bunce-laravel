<?php

declare(strict_types=1);

use Bunce\Laravel\DataTransferObjects\Attributes\CreateAttributeData;
use Bunce\Laravel\Enums\AttributeDataType;

it('converts an enum data type to the API shape', function (): void {
    $data = new CreateAttributeData(name: 'Date of Birth', dataType: AttributeDataType::TIMESTAMP);

    expect($data->toArray())->toBe(['name' => 'Date of Birth', 'data_type' => 'timestamp']);
});

it('keeps a data type that is a plain string', function (): void {
    $data = new CreateAttributeData(name: 'Plan', dataType: 'text');

    expect($data->toArray())->toBe(['name' => 'Plan', 'data_type' => 'text']);
});
