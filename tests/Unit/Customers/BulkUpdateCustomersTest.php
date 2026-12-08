<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Customers\BulkUpdateCustomerData;
use Bunce\Laravel\Exceptions\BunceValidationException;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Customers\BulkUpdateCustomers;
use Illuminate\Support\Collection;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('sends the customers to PUT /customers/bulk-update', function (): void {
    $mockClient = new MockClient([BulkUpdateCustomers::class => MockResponse::make(['success' => true, 'message' => 'Customers updated.', 'data' => []])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new BulkUpdateCustomers(new Collection([
        new BulkUpdateCustomerData(customerId: 'cust_1', firstName: 'Ada'),
        new BulkUpdateCustomerData(customerId: 'cust_2', email: 'alan@example.com', phoneNo: '2'),
    ])));

    $mockClient->assertSent(fn (Request $request, Response $response): bool => $request->getMethod() === Method::PUT
        && $response->getPendingRequest()->getUri()->getPath() === '/v1/customers/bulk-update'
        && $response->getPendingRequest()->getUri()->getQuery() === ''
        && (string) $response->getPsrRequest()->getBody() === '{"customers":[{"customer_id":"cust_1","first_name":"Ada"},{"customer_id":"cust_2","email":"alan@example.com","phone_no":"2"}]}');
});

it('maps the response to a list of Customer', function (): void {
    $mockClient = new MockClient([BulkUpdateCustomers::class => MockResponse::make([
        'success' => true,
        'message' => 'Customers updated successfully.',
        'data' => [
            ['customer_id' => 'cust_1', 'first_name' => 'Ada', 'last_name' => 'Lovelace'],
            ['customer_id' => 'cust_2', 'first_name' => 'Alan', 'last_name' => 'Turing'],
        ],
    ])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $request = new BulkUpdateCustomers(new Collection([new BulkUpdateCustomerData(customerId: 'cust_1')]));
    $customers = $request->createDtoFromResponse($connector->send($request));

    expect($customers)->toHaveCount(2)
        ->and($customers[0]->customerId)->toBe('cust_1')
        ->and($customers[0]->lastName)->toBe('Lovelace')
        ->and($customers[1]->firstName)->toBe('Alan');
});

it('maps an empty response to an empty list', function (): void {
    $mockClient = new MockClient([BulkUpdateCustomers::class => MockResponse::make(['success' => true, 'message' => 'Customers updated.', 'data' => []])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $request = new BulkUpdateCustomers(new Collection([new BulkUpdateCustomerData(customerId: 'cust_1')]));

    expect($request->createDtoFromResponse($connector->send($request)))->toBe([]);
});

it('updates customers in bulk through the facade', function (): void {
    $mockClient = MockClient::global([BulkUpdateCustomers::class => MockResponse::make([
        'success' => true,
        'message' => 'Customers updated successfully.',
        'data' => [['customer_id' => 'cust_1', 'first_name' => 'Ada'], ['customer_id' => 'cust_2', 'first_name' => 'Alan']],
    ])]);

    /** @var BunceConnector $bunce */
    $bunce = Bunce::getFacadeRoot();

    $customers = $bunce->bulkUpdateCustomers(new Collection([
        new BulkUpdateCustomerData(customerId: 'cust_1', firstName: 'Ada'),
        new BulkUpdateCustomerData(customerId: 'cust_2', firstName: 'Alan'),
    ]));

    expect($customers)->toHaveCount(2)
        ->and($customers[0]->customerId)->toBe('cust_1')
        ->and($customers[1]->firstName)->toBe('Alan');

    $mockClient->assertSentCount(1);
});

it('throws on a failed bulkUpdateCustomers()', function (): void {
    MockClient::global([BulkUpdateCustomers::class => MockResponse::make([
        'success' => false,
        'message' => 'The customers.0.email field must be a valid email address.',
        'errors' => ['customers.0.email' => ['The customers.0.email field must be a valid email address.']],
    ], 422)]);

    /** @var BunceConnector $bunce */
    $bunce = Bunce::getFacadeRoot();

    $bunce->bulkUpdateCustomers(new Collection([new BulkUpdateCustomerData(customerId: 'cust_1', email: 'nope')]));
})->throws(BunceValidationException::class);
