<?php

declare(strict_types=1);

use Bunce\Laravel\DataTransferObjects\Attributes\UpdateAttributeData;
use Bunce\Laravel\Enums\AttributeDataType;

it('converts every field to the API shape', function (): void {
    $data = new UpdateAttributeData(name: 'Birthday', dataType: AttributeDataType::TEXT);

    expect($data->toArray())->toBe(['name' => 'Birthday', 'data_type' => 'text']);
});

it('keeps a data type that is a plain string', function (): void {
    expect((new UpdateAttributeData(dataType: 'numeric'))->toArray())->toBe(['data_type' => 'numeric']);
});

it('drops null fields', function (): void {
    expect((new UpdateAttributeData(name: 'Birthday'))->toArray())->toBe(['name' => 'Birthday'])
        ->and((new UpdateAttributeData)->toArray())->toBe([]);
});

it('keeps a name that is empty but not null', function (): void {
    expect((new UpdateAttributeData(name: ''))->toArray())->toBe(['name' => '']);
});
