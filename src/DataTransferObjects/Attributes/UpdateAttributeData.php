<?php

declare(strict_types=1);

namespace Bunce\Laravel\DataTransferObjects\Attributes;

use Bunce\Laravel\Enums\AttributeDataType;

class UpdateAttributeData
{
    public function __construct(
        public readonly ?string $name = null,
        public readonly AttributeDataType|string|null $dataType = null,
    ) {}

    /**
     * The fields that are null are left out.
     *
     * @return array{name?: string, data_type?: string}
     */
    public function toArray(): array
    {
        return array_filter([
            'name' => $this->name,
            'data_type' => $this->dataType instanceof AttributeDataType ? $this->dataType->value : $this->dataType,
        ], fn (?string $value): bool => $value !== null);
    }
}
