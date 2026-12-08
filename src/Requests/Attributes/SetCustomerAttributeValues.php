<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Attributes;

use Bunce\Laravel\DataTransferObjects\Attributes\CustomerAttributeValueData;
use Illuminate\Support\Collection;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Traits\Body\HasJsonBody;

class SetCustomerAttributeValues extends Request implements HasBody
{
    use HasJsonBody;

    protected Method $method = Method::POST;

    /**
     * @param  Collection<int, CustomerAttributeValueData>  $values
     */
    public function __construct(
        private readonly Collection $values,
    ) {}

    public function resolveEndpoint(): string
    {
        return '/attributes/customers';
    }

    /**
     * @return array{attributes: list<array<string, mixed>>}
     */
    protected function defaultBody(): array
    {
        return [
            'attributes' => array_values(
                $this->values->map(fn (CustomerAttributeValueData $value): array => $value->toArray())->all(),
            ),
        ];
    }
}
