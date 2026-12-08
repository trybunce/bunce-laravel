<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Exceptions\BunceNotFoundException;
use Bunce\Laravel\Exceptions\InvalidPathSegmentException;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Customers\GetCustomer;
use Bunce\Laravel\Resources\Customers\Customer;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('sends GET /customers/{id}', function (): void {
    $mockClient = new MockClient([GetCustomer::class => MockResponse::make(['success' => true, 'message' => 'Customer fetched.', 'data' => []])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new GetCustomer('cust_1'));

    $mockClient->assertSent(fn (Request $request, Response $response): bool => $request->getMethod() === Method::GET
        && $response->getPendingRequest()->getUri()->getPath() === '/v1/customers/cust_1'
        && $response->getPendingRequest()->getUri()->getQuery() === ''
        && (string) $response->getPsrRequest()->getBody() === '');
});

it('encodes the customer ID in the path', function (): void {
    $mockClient = new MockClient([GetCustomer::class => MockResponse::make(['success' => true, 'message' => 'Customer fetched.', 'data' => []])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new GetCustomer('a b@c'));

    $mockClient->assertSent(fn (Request $request, Response $response): bool => $response->getPendingRequest()->getUri()->getPath() === '/v1/customers/a%20b%40c');
});

it('maps the response to a Customer', function (): void {
    $mockClient = new MockClient([GetCustomer::class => MockResponse::make([
        'success' => true,
        'message' => 'Customer fetched successfully.',
        'data' => [
            'customer_id' => 'cust_1',
            'first_name' => 'Ada',
            'last_name' => 'Lovelace',
            'email' => 'ada@example.com',
            'phone_no' => '+2348012345678',
            'customer_created_at' => '2023-12-17T08:45:52Z',
            'updated_at' => '2023-12-18T08:45:52Z',
            'providers' => null,
            'last_interaction' => null,
        ],
    ])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $request = new GetCustomer('cust_1');
    $customer = $request->createDtoFromResponse($connector->send($request));

    expect($customer->customerId)->toBe('cust_1')
        ->and($customer->firstName)->toBe('Ada')
        ->and($customer->lastName)->toBe('Lovelace')
        ->and($customer->email)->toBe('ada@example.com')
        ->and($customer->phoneNo)->toBe('+2348012345678')
        ->and($customer->customerCreatedAt)->toBe('2023-12-17T08:45:52Z')
        ->and($customer->updatedAt)->toBe('2023-12-18T08:45:52Z')
        ->and($customer->providers)->toBeNull()
        ->and($customer->lastInteraction)->toBeNull()
        ->and($customer->devices)->toBe([]);
});

it('gets a customer through the facade', function (): void {
    $mockClient = MockClient::global([GetCustomer::class => MockResponse::make([
        'success' => true,
        'message' => 'Customer fetched successfully.',
        'data' => ['customer_id' => 'cust_1', 'first_name' => 'Ada'],
    ])]);

    /** @var BunceConnector $bunce */
    $bunce = Bunce::getFacadeRoot();

    $customer = $bunce->getCustomer('cust_1');

    expect($customer)->toBeInstanceOf(Customer::class)
        ->and($customer->customerId)->toBe('cust_1')
        ->and($customer->firstName)->toBe('Ada');

    $mockClient->assertSent(fn (Request $request, Response $response): bool => $response->getPendingRequest()->getUri()->getPath() === '/v1/customers/cust_1');
});

it('throws on a failed getCustomer()', function (): void {
    MockClient::global([GetCustomer::class => MockResponse::make([
        'success' => false,
        'message' => 'Customer not found.',
    ], 404)]);

    /** @var BunceConnector $bunce */
    $bunce = Bunce::getFacadeRoot();

    $bunce->getCustomer('missing');
})->throws(BunceNotFoundException::class);

it('rejects unsafe IDs in getCustomer()', function (string $customerId): void {
    $mockClient = MockClient::global([GetCustomer::class => MockResponse::make(['success' => true, 'message' => 'Customer fetched.', 'data' => []])]);

    /** @var BunceConnector $bunce */
    $bunce = Bunce::getFacadeRoot();

    expect(fn () => $bunce->getCustomer($customerId))->toThrow(InvalidPathSegmentException::class);

    $mockClient->assertNothingSent();
})->with(['', 'a/b']);
