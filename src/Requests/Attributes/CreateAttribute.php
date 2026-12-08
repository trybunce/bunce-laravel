<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Attributes;

use Bunce\Laravel\DataTransferObjects\Attributes\CreateAttributeData;
use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Resources\Attributes\Attribute;
use Bunce\Laravel\Responses\BunceApiResponse;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

class CreateAttribute extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly CreateAttributeData $data,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/attributes';
    }

    public function createDtoFromResponse(Response $response): Attribute
    {
        if (! $response instanceof BunceApiResponse) {
            throw new BunceException('The response is not a Bunce API response.');
        }

        return Attribute::fromArray($response->dataObject());
    }

    /**
     * @return array{name: string, data_type: string}
     */
    protected function defaultBody(): array
    {
        return $this->data->toArray();
    }
}
