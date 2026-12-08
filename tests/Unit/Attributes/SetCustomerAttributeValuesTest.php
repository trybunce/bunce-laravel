<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Attributes\CustomerAttributeValueData;
use Bunce\Laravel\DataTransferObjects\Customers\CustomerData;
use Bunce\Laravel\Requests\Attributes\SetCustomerAttributeValues;
use Illuminate\Support\Collection;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

function setCustomerAttributeValuesMock(): MockClient
{
    return new MockClient([
        SetCustomerAttributeValues::class => MockResponse::make([
            'success' => true,
            'message' => 'Customer attributes successfully updated.',
            'data' => [
                'saved' => [['id' => 'val_1', 'attribute_id' => 'attr_1', 'customer_email' => 'ada@example.test']],
                'errors' => ['1' => 'Provided value is not a valid format for timestamp attribute.'],
            ],
        ]),
    ]);
}

/**
 * @return Collection<int, CustomerAttributeValueData>
 */
function setCustomerAttributeValuesInput(): Collection
{
    return new Collection([
        new CustomerAttributeValueData(id: 'attr_1', value: 'Gold', customerEmail: 'ada@example.test'),
        new CustomerAttributeValueData(id: 'attr_2', value: '2000-01-31T00:00:00Z', customerId: 'cus_2'),
        new CustomerAttributeValueData(id: 'attr_3', value: '42', customer: new CustomerData(email: 'grace@example.test')),
    ]);
}

it('posts the values to /attributes/customers', function (): void {
    $mockClient = setCustomerAttributeValuesMock();

    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new SetCustomerAttributeValues(setCustomerAttributeValuesInput()));

    $mockClient->assertSentCount(1);
    $mockClient->assertSent(fn (Request $request, Response $response): bool => $request->getMethod() === Method::POST
        && $response->getPendingRequest()->getUri()->getPath() === '/v1/attributes/customers'
        && (string) $response->getPsrRequest()->getBody() === '{"attributes":['
            .'{"id":"attr_1","value":"Gold","customer_email":"ada@example.test"},'
            .'{"id":"attr_2","value":"2000-01-31T00:00:00Z","customer_id":"cus_2"},'
            .'{"id":"attr_3","value":"42","customer":{"email":"grace@example.test"}}'
            .']}');
});

it('sends a collection with gaps in its keys as a JSON list', function (): void {
    $mockClient = setCustomerAttributeValuesMock();

    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $values = setCustomerAttributeValuesInput()->forget(0);

    $connector->send(new SetCustomerAttributeValues($values));

    $mockClient->assertSent(fn (Request $request, Response $response): bool => str_starts_with((string) $response->getPsrRequest()->getBody(), '{"attributes":[{"id":"attr_2"'));
});

it('sends a collection with string keys as a JSON list', function (): void {
    $mockClient = setCustomerAttributeValuesMock();

    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    /** @var Collection<string, CustomerAttributeValueData> $values */
    $values = new Collection(['gold' => new CustomerAttributeValueData(id: 'attr_1', value: 'Gold', customerId: 'cus_1')]);

    $connector->send(new SetCustomerAttributeValues($values));

    $mockClient->assertSent(fn (Request $request, Response $response): bool => (string) $response->getPsrRequest()->getBody() === '{"attributes":[{"id":"attr_1","value":"Gold","customer_id":"cus_1"}]}');
});

it('maps the response to a BulkResult', function (): void {
    $connector = new BunceConnector;
    $connector->withMockClient(setCustomerAttributeValuesMock());

    $request = new SetCustomerAttributeValues(setCustomerAttributeValuesInput());
    $result = $request->createDtoFromResponse($connector->send($request));

    expect($result->saved)->toBe([['id' => 'val_1', 'attribute_id' => 'attr_1', 'customer_email' => 'ada@example.test']])
        ->and($result->errors)->toBe(['1' => 'Provided value is not a valid format for timestamp attribute.'])
        ->and($result->hasErrors())->toBeTrue();
});
