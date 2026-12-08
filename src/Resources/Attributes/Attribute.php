<?php

declare(strict_types=1);

namespace Bunce\Laravel\Resources\Attributes;

use Bunce\Laravel\Enums\AttributeDataType;
use Bunce\Laravel\Exceptions\BunceException;

/**
 * A customer attribute. A data type the enum does not know stays a string, so a new API type never breaks a read.
 */
class Attribute
{
    public function __construct(
        public readonly string $id,
        public readonly ?string $name,
        public readonly AttributeDataType|string|null $dataType,
    ) {}

    /**
     * @param  array{id?: mixed, name?: mixed, data_type?: mixed}  $data
     *
     * @throws BunceException when the data has no id
     */
    public static function fromArray(array $data): self
    {
        $id = $data['id'] ?? null;

        if (! is_string($id)) {
            throw new BunceException('The Bunce API attribute has no id.');
        }

        $dataType = $data['data_type'] ?? null;

        return new self(
            $id,
            is_string($data['name'] ?? null) ? $data['name'] : null,
            is_string($dataType) ? (AttributeDataType::tryFrom($dataType) ?? $dataType) : null,
        );
    }
}
