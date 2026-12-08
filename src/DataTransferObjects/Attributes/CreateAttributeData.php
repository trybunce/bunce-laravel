<?php

declare(strict_types=1);

namespace Bunce\Laravel\DataTransferObjects\Attributes;

use Bunce\Laravel\Enums\AttributeDataType;

class CreateAttributeData
{
    public function __construct(
        public readonly string $name,
        public readonly AttributeDataType|string $dataType,
    ) {}

    /**
     * @return array{name: string, data_type: string}
     */
    public function toArray(): array
    {
        return [
            'name' => $this->name,
            'data_type' => $this->dataType instanceof AttributeDataType ? $this->dataType->value : $this->dataType,
        ];
    }
}
