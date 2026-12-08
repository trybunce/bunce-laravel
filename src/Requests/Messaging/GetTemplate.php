<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Messaging;

use Bunce\Laravel\Support\PathSegment;
use Saloon\Enums\Method;
use Saloon\Http\Request;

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
}
