<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Attributes;

use Bunce\Laravel\Support\PathSegment;
use Saloon\Enums\Method;
use Saloon\Http\Request;

class DeleteAttribute extends Request
{
    protected Method $method = Method::DELETE;

    public function __construct(
        private readonly string $attributeId,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/attributes/'.PathSegment::encode($this->attributeId, 'attribute ID');
    }
}
