<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Attributes;

use Bunce\Laravel\DataTransferObjects\Attributes\UpdateAttributeData;
use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Resources\Attributes\Attribute;
use Bunce\Laravel\Responses\BunceApiResponse;
use Bunce\Laravel\Support\PathSegment;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasStringBody;

class UpdateAttribute extends Request implements HasBody
{
    use HasStringBody;

    protected Method $method = Method::PATCH;

    public function __construct(
        private readonly string $attributeId,
        private readonly UpdateAttributeData $data,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/attributes/'.PathSegment::encode($this->attributeId, 'attribute ID');
    }

    public function createDtoFromResponse(Response $response): Attribute
    {
        if (! $response instanceof BunceApiResponse) {
            throw new BunceException('The response is not a Bunce API response.');
        }

        return Attribute::fromArray($response->dataObject());
    }

    /**
     * @return array<string, string>
     */
    protected function defaultHeaders(): array
    {
        return ['Content-Type' => 'application/json'];
    }

    /**
     * Written as a string, so an update without fields is sent as {} and not as [].
     */
    protected function defaultBody(): string
    {
        return json_encode((object) $this->data->toArray(), JSON_THROW_ON_ERROR);
    }
}
