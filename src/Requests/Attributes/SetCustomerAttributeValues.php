<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Attributes;

use Bunce\Laravel\DataTransferObjects\Attributes\CustomerAttributeValueData;
use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Resources\BulkResult;
use Bunce\Laravel\Responses\BunceApiResponse;
use Illuminate\Support\Collection;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;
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

    public function createDtoFromResponse(Response $response): BulkResult
    {
        if (! $response instanceof BunceApiResponse) {
            throw new BunceException('The response is not a Bunce API response.');
        }

        return BulkResult::fromResponse($response);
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
