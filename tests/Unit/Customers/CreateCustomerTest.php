<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Customers\CreateCustomerData;
use Bunce\Laravel\DataTransferObjects\Customers\DeviceData;
use Bunce\Laravel\Enums\DeviceType;
use Bunce\Laravel\Exceptions\BunceValidationException;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Customers\CreateCustomer;
use Bunce\Laravel\Resources\Customers\Customer;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('sends the customer to POST /customers', function (): void {
    $mockClient = new MockClient([CreateCustomer::class => MockResponse::make(['success' => true, 'message' => 'Customer created.', 'data' => []])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new CreateCustomer(new CreateCustomerData(
        firstName: 'Ada',
        lastName: 'Lovelace',
        phoneNo: '+2348012345678',
        customerId: 'cust_1',
        email: 'ada@example.com',
        devices: [new DeviceData(DeviceType::IOS, 'token-1')],
    )));

    $mockClient->assertSent(fn (Request $request, Response $response): bool => $request->getMethod() === Method::POST
        && $response->getPendingRequest()->getUri()->getPath() === '/v1/customers'
        && $response->getPendingRequest()->getUri()->getQuery() === ''
        && (string) $response->getPsrRequest()->getBody() === '{"customer_id":"cust_1","email":"ada@example.com","first_name":"Ada","last_name":"Lovelace","phone_no":"+2348012345678","devices":[{"device_type":"ios","device_token":"token-1"}]}');
});

it('leaves the fields that are null out of the body', function (): void {
    $mockClient = new MockClient([CreateCustomer::class => MockResponse::make(['success' => true, 'message' => 'Customer created.', 'data' => []])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new CreateCustomer(new CreateCustomerData(firstName: 'Ada', lastName: 'Lovelace', phoneNo: '1', email: 'ada@example.com')));

    $mockClient->assertSent(fn (Request $request, Response $response): bool => (string) $response->getPsrRequest()->getBody() === '{"email":"ada@example.com","first_name":"Ada","last_name":"Lovelace","phone_no":"1"}');
});

it('maps the response to a Customer', function (): void {
    $mockClient = new MockClient([CreateCustomer::class => MockResponse::make([
        'success' => true,
        'message' => 'Customer created successfully.',
        'data' => [
            'customer_id' => 'cust_1',
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
            'email' => 'ada@example.com',
            'phone_no' => '+2348012345678',
            'providers' => null,
            'customer_created_at' => '2023-12-17T08:45:52Z',
            'updated_at' => '2023-12-18T08:45:52Z',
            'last_interaction' => null,
            'devices' => [
                ['device_id' => 'dev_1', 'device_type' => 'ios', 'token' => 'token-1', 'created_at' => '2023-12-17T08:45:52Z'],
            ],
        ],
    ])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $customer = $connector->send(new CreateCustomer(new CreateCustomerData(firstName: 'Ada', lastName: 'Lovelace', phoneNo: '1', customerId: 'cust_1')))->dto();

    assert($customer instanceof Customer);

    expect($customer->customerId)->toBe('cust_1')
        ->and($customer->firstName)->toBe('Ada')
        ->and($customer->lastName)->toBe('Lovelace')
        ->and($customer->email)->toBe('ada@example.com')
        ->and($customer->phoneNo)->toBe('+2348012345678')
        ->and($customer->providers)->toBeNull()
        ->and($customer->customerCreatedAt)->toBe('2023-12-17T08:45:52Z')
        ->and($customer->updatedAt)->toBe('2023-12-18T08:45:52Z')
        ->and($customer->lastInteraction)->toBeNull()
        ->and($customer->devices)->toHaveCount(1)
        ->and($customer->devices[0]->deviceId)->toBe('dev_1')
        ->and($customer->devices[0]->token)->toBe('token-1');
});

it('maps a response without optional fields to a Customer', function (): void {
    $mockClient = new MockClient([CreateCustomer::class => MockResponse::make([
        'success' => true,
        'message' => 'Customer created successfully.',
        'data' => ['customer_id' => 'cust_1', 'email' => 'ada@example.com'],
    ])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $customer = $connector->send(new CreateCustomer(new CreateCustomerData(firstName: 'Ada', lastName: 'Lovelace', phoneNo: '1', customerId: 'cust_1')))->dto();

    assert($customer instanceof Customer);

    expect($customer->customerId)->toBe('cust_1')
        ->and($customer->firstName)->toBeNull()
        ->and($customer->devices)->toBe([]);
});

it('creates a customer through the facade', function (): void {
    $mockClient = MockClient::global([CreateCustomer::class => MockResponse::make([
        'success' => true,
        'message' => 'Customer created successfully.',
        'data' => ['customer_id' => 'cust_1', 'first_name' => 'Ada', 'email' => 'ada@example.com'],
    ])]);

    /** @var BunceConnector $bunce */
    $bunce = Bunce::getFacadeRoot();

    $customer = $bunce->createCustomer(new CreateCustomerData(firstName: 'Ada', lastName: 'Lovelace', phoneNo: '1', customerId: 'cust_1'));

    expect($customer)->toBeInstanceOf(Customer::class)
        ->and($customer->customerId)->toBe('cust_1')
        ->and($customer->firstName)->toBe('Ada');

    $mockClient->assertSentCount(1);
});

it('throws on a failed createCustomer()', function (): void {
    MockClient::global([CreateCustomer::class => MockResponse::make([
        'success' => false,
        'message' => 'The email field must be a valid email address.',
        'errors' => ['email' => ['The email field must be a valid email address.']],
    ], 422)]);

    /** @var BunceConnector $bunce */
    $bunce = Bunce::getFacadeRoot();

    $bunce->createCustomer(new CreateCustomerData(firstName: 'Ada', lastName: 'Lovelace', phoneNo: '1', email: 'nope'));
})->throws(BunceValidationException::class);
