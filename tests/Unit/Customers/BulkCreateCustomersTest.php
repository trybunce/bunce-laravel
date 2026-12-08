<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Customers\CreateCustomerData;
use Bunce\Laravel\Exceptions\BunceValidationException;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Customers\BulkCreateCustomers;
use Illuminate\Support\Collection;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('sends the customers to POST /customers/bulk', function (): void {
    $mockClient = new MockClient([BulkCreateCustomers::class => MockResponse::make(['success' => true, 'message' => 'Customers created.', 'data' => []])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new BulkCreateCustomers(new Collection([
        new CreateCustomerData(firstName: 'Ada', lastName: 'Lovelace', phoneNo: '1', customerId: 'cust_1'),
        new CreateCustomerData(firstName: 'Alan', lastName: 'Turing', phoneNo: '2', email: 'alan@example.com'),
    ])));

    $mockClient->assertSent(fn (Request $request, Response $response): bool => $request->getMethod() === Method::POST
        && $response->getPendingRequest()->getUri()->getPath() === '/v1/customers/bulk'
        && $response->getPendingRequest()->getUri()->getQuery() === ''
        && (string) $response->getPsrRequest()->getBody() === '{"customers":[{"customer_id":"cust_1","first_name":"Ada","last_name":"Lovelace","phone_no":"1"},{"email":"alan@example.com","first_name":"Alan","last_name":"Turing","phone_no":"2"}]}');
});

it('sends a keyed collection as a json list', function (): void {
    $mockClient = new MockClient([BulkCreateCustomers::class => MockResponse::make(['success' => true, 'message' => 'Customers created.', 'data' => []])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new BulkCreateCustomers(new Collection([
        'first' => new CreateCustomerData(firstName: 'Ada', lastName: 'Lovelace', phoneNo: '1', customerId: 'cust_1'),
    ])));

    $mockClient->assertSent(fn (Request $request, Response $response): bool => (string) $response->getPsrRequest()->getBody() === '{"customers":[{"customer_id":"cust_1","first_name":"Ada","last_name":"Lovelace","phone_no":"1"}]}');
});

it('maps the response to a list of Customer', function (): void {
    $mockClient = new MockClient([BulkCreateCustomers::class => MockResponse::make([
        'success' => true,
        'message' => 'Customers created successfully.',
        'data' => [
            ['customer_id' => 'cust_1', 'first_name' => 'Ada', 'last_name' => 'Lovelace', 'email' => null, 'phone_no' => '1'],
            ['customer_id' => 'cust_2', 'first_name' => 'Alan', 'last_name' => 'Turing', 'email' => 'alan@example.com', 'phone_no' => '2'],
        ],
    ])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $request = new BulkCreateCustomers(new Collection([new CreateCustomerData(firstName: 'Ada', lastName: 'Lovelace', phoneNo: '1', customerId: 'cust_1')]));
    $customers = $request->createDtoFromResponse($connector->send($request));

    expect($customers)->toHaveCount(2)
        ->and($customers[0]->customerId)->toBe('cust_1')
        ->and($customers[0]->email)->toBeNull()
        ->and($customers[1]->customerId)->toBe('cust_2')
        ->and($customers[1]->email)->toBe('alan@example.com');
});

it('maps an empty response to an empty list', function (): void {
    $mockClient = new MockClient([BulkCreateCustomers::class => MockResponse::make(['success' => true, 'message' => 'Customers created.', 'data' => []])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $request = new BulkCreateCustomers(new Collection([new CreateCustomerData(firstName: 'Ada', lastName: 'Lovelace', phoneNo: '1', customerId: 'cust_1')]));
    $customers = $request->createDtoFromResponse($connector->send($request));

    expect($customers)->toBe([]);
});

it('creates customers in bulk through the facade', function (): void {
    $mockClient = MockClient::global([BulkCreateCustomers::class => MockResponse::make([
        'success' => true,
        'message' => 'Customers created successfully.',
        'data' => [['customer_id' => 'cust_1', 'first_name' => 'Ada'], ['customer_id' => 'cust_2', 'first_name' => 'Alan']],
    ])]);

    /** @var BunceConnector $bunce */
    $bunce = Bunce::getFacadeRoot();

    $customers = $bunce->bulkCreateCustomers(new Collection([
        new CreateCustomerData(firstName: 'Ada', lastName: 'Lovelace', phoneNo: '1', customerId: 'cust_1'),
        new CreateCustomerData(firstName: 'Alan', lastName: 'Turing', phoneNo: '2', customerId: 'cust_2'),
    ]));

    expect($customers)->toHaveCount(2)
        ->and($customers[0]->customerId)->toBe('cust_1')
        ->and($customers[1]->firstName)->toBe('Alan');

    $mockClient->assertSentCount(1);
});

it('throws on a failed bulkCreateCustomers()', function (): void {
    MockClient::global([BulkCreateCustomers::class => MockResponse::make([
        'status' => false,
        'message' => 'Validation failed.',
        'errors' => ['customers.0.first_name is required'],
    ], 422)]);

    /** @var BunceConnector $bunce */
    $bunce = Bunce::getFacadeRoot();

    $bunce->bulkCreateCustomers(new Collection([new CreateCustomerData(firstName: '', lastName: 'Lovelace', phoneNo: '1', customerId: 'cust_1')]));
})->throws(BunceValidationException::class);
