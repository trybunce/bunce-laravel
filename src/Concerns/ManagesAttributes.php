<?php

declare(strict_types=1);

namespace Bunce\Laravel\Concerns;

use Bunce\Laravel\DataTransferObjects\Attributes\CreateAttributeData;
use Bunce\Laravel\DataTransferObjects\Attributes\UpdateAttributeData;
use Bunce\Laravel\Requests\Attributes\CreateAttribute;
use Bunce\Laravel\Requests\Attributes\GetAttributes;
use Bunce\Laravel\Requests\Attributes\UpdateAttribute;
use Bunce\Laravel\Resources\Attributes\Attribute;
use Bunce\Laravel\Resources\CursorPage;
use Saloon\Http\Connector;

/**
 * Connector methods for the attributes module: manage customer attributes.
 *
 * @phpstan-require-extends Connector
 */
trait ManagesAttributes
{
    /**
     * Creates an attribute.
     */
    public function createAttribute(CreateAttributeData $data): Attribute
    {
        $request = new CreateAttribute($data);

        return $request->createDtoFromResponse($this->send($request));
    }

    /**
     * Gets one page of attributes. Pass the cursor of the previous page to read the next one.
     *
     * @return CursorPage<Attribute>
     */
    public function getAttributes(?int $perPage = null, ?string $cursor = null): CursorPage
    {
        $request = new GetAttributes($perPage, $cursor);

        return $request->createDtoFromResponse($this->send($request));
    }

    /**
     * Updates the name or the data type of an attribute.
     */
    public function updateAttribute(string $attributeId, UpdateAttributeData $data): Attribute
    {
        $request = new UpdateAttribute($attributeId, $data);

        return $request->createDtoFromResponse($this->send($request));
    }
}
