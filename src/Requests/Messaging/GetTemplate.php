<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Messaging;

use Bunce\Laravel\Resources\Messaging\Template;
use Bunce\Laravel\Responses\BunceApiResponse;
use Bunce\Laravel\Support\PathSegment;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

class GetTemplate extends Request
{
    protected Method $method = Method::GET;

    public function __construct(
        private readonly string $templateId,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/messaging/transactional/templates/'.PathSegment::encode($this->templateId, 'template ID');
    }

    public function createDtoFromResponse(Response $response): Template
    {
        assert($response instanceof BunceApiResponse);

        return Template::fromArray($response->dataObject());
    }
}
