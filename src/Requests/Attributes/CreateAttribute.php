<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Attributes;

use Bunce\Laravel\DataTransferObjects\Attributes\CreateAttributeData;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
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

    /**
     * @return array{name: string, data_type: string}
     */
    protected function defaultBody(): array
    {
        return $this->data->toArray();
    }
}
