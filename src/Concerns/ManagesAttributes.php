<?php

declare(strict_types=1);

namespace Bunce\Laravel\Concerns;

use Bunce\Laravel\DataTransferObjects\Attributes\CreateAttributeData;
use Bunce\Laravel\Requests\Attributes\CreateAttribute;
use Bunce\Laravel\Resources\Attributes\Attribute;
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
}
