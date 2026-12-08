<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Messaging;

use Bunce\Laravel\DataTransferObjects\Messaging\CreateTemplateData;
use Bunce\Laravel\Resources\Messaging\Template;
use Bunce\Laravel\Responses\BunceApiResponse;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
use Saloon\Traits\Body\HasJsonBody;

class CreateTemplate extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    public function __construct(
        private readonly CreateTemplateData $data,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/messaging/transactional/templates';
    }

    public function createDtoFromResponse(Response $response): Template
    {
        assert($response instanceof BunceApiResponse);

        return Template::fromArray($response->dataObject());
    }

    /**
     * @return array<string, mixed>
     */
    protected function defaultBody(): array
    {
        return $this->data->toArray();
    }
}
