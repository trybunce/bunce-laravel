<?php

declare(strict_types=1);

namespace Bunce\Laravel\Resources\Attributes;

use Bunce\Laravel\Enums\AttributeDataType;

/**
 * A customer attribute. A data type the enum does not know stays a string, so a new API type never breaks a read.
 */
class Attribute
{
    public function __construct(
        public readonly ?string $id,
        public readonly ?string $name,
        public readonly AttributeDataType|string|null $dataType,
    ) {}

    /**
     * @param  array{id?: mixed, name?: mixed, data_type?: mixed}  $data
     */
    public static function fromArray(array $data): self
    {
        $dataType = $data['data_type'] ?? null;

        return new self(
            is_string($data['id'] ?? null) ? $data['id'] : null,
            is_string($data['name'] ?? null) ? $data['name'] : null,
            is_string($dataType) ? (AttributeDataType::tryFrom($dataType) ?? $dataType) : null,
        );
    }
}
