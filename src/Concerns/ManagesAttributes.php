<?php

declare(strict_types=1);

namespace Bunce\Laravel\Concerns;

use Bunce\Laravel\DataTransferObjects\Attributes\CreateAttributeData;
use Bunce\Laravel\DataTransferObjects\Attributes\CustomerAttributeValueData;
use Bunce\Laravel\DataTransferObjects\Attributes\UpdateAttributeData;
use Bunce\Laravel\Requests\Attributes\CreateAttribute;
use Bunce\Laravel\Requests\Attributes\DeleteAttribute;
use Bunce\Laravel\Requests\Attributes\GetAttributes;
use Bunce\Laravel\Requests\Attributes\SetCustomerAttributeValues;
use Bunce\Laravel\Requests\Attributes\UpdateAttribute;
use Bunce\Laravel\Resources\Attributes\Attribute;
use Bunce\Laravel\Resources\BulkResult;
use Bunce\Laravel\Resources\CursorPage;
use Bunce\Laravel\Responses\BunceApiResponse;
use Illuminate\Support\Collection;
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

    /**
     * Deletes an attribute. Returns whether the API confirmed it.
     */
    public function deleteAttribute(string $attributeId): bool
    {
        $response = $this->send(new DeleteAttribute($attributeId));

        return $response instanceof BunceApiResponse && $response->success();
    }

    /**
     * Sets attribute values for customers in one request. A row the API rejects comes back in the errors of the
     * result, so check `hasErrors()` after the call.
     *
     * @param  Collection<int, CustomerAttributeValueData>  $values
     */
    public function setCustomerAttributeValues(Collection $values): BulkResult
    {
        $request = new SetCustomerAttributeValues($values);

        return $request->createDtoFromResponse($this->send($request));
    }
}
