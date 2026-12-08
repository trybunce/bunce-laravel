<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Customers\DeviceData;
use Bunce\Laravel\DataTransferObjects\Customers\UpdateCustomerData;
use Bunce\Laravel\Enums\DeviceType;
use Bunce\Laravel\Exceptions\BunceValidationException;
use Bunce\Laravel\Exceptions\InvalidPathSegmentException;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Customers\UpdateCustomer;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('sends the changes to PUT /customers/{id}', function (): void {
    $mockClient = new MockClient([UpdateCustomer::class => MockResponse::make(['success' => true, 'message' => 'Customer updated successfully'])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new UpdateCustomer('cust_1', new UpdateCustomerData(
        email: 'ada@example.com',
        firstName: 'Ada',
        devices: [new DeviceData(DeviceType::IOS, 'token-1')],
    )));

    $mockClient->assertSent(fn (Request $request, Response $response): bool => $request->getMethod() === Method::PUT
        && $response->getPendingRequest()->getUri()->getPath() === '/v1/customers/cust_1'
        && $response->getPendingRequest()->getUri()->getQuery() === ''
        && (string) $response->getPsrRequest()->getBody() === '{"email":"ada@example.com","first_name":"Ada","devices":[{"device_type":"ios","device_token":"token-1"}]}');
});

it('sends an empty update as exactly {}', function (): void {
    $mockClient = new MockClient([UpdateCustomer::class => MockResponse::make(['success' => true, 'message' => 'Customer updated successfully'])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new UpdateCustomer('cust_1', new UpdateCustomerData));

    $mockClient->assertSent(fn (Request $request, Response $response): bool => (string) $response->getPsrRequest()->getBody() === '{}'
        && $response->getPsrRequest()->getHeaderLine('Content-Type') === 'application/json');
});

it('encodes the customer ID in the path', function (): void {
    $mockClient = new MockClient([UpdateCustomer::class => MockResponse::make(['success' => true, 'message' => 'Customer updated successfully'])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new UpdateCustomer('a b@c', new UpdateCustomerData(firstName: 'Ada')));

    $mockClient->assertSent(fn (Request $request, Response $response): bool => $response->getPendingRequest()->getUri()->getPath() === '/v1/customers/a%20b%40c');
});

it('updates a customer through the facade', function (): void {
    $mockClient = MockClient::global([UpdateCustomer::class => MockResponse::make(['success' => true, 'message' => 'Customer updated successfully'])]);

    /** @var BunceConnector $bunce */
    $bunce = Bunce::getFacadeRoot();

    expect($bunce->updateCustomer('cust_1', new UpdateCustomerData(firstName: 'Ada')))->toBeTrue();

    $mockClient->assertSent(fn (Request $request, Response $response): bool => $response->getPendingRequest()->getUri()->getPath() === '/v1/customers/cust_1'
        && (string) $response->getPsrRequest()->getBody() === '{"first_name":"Ada"}');
});

it('returns false when the envelope does not say success', function (): void {
    MockClient::global([UpdateCustomer::class => MockResponse::make(['success' => false, 'message' => 'Nothing changed.'])]);

    /** @var BunceConnector $bunce */
    $bunce = Bunce::getFacadeRoot();

    expect($bunce->updateCustomer('cust_1', new UpdateCustomerData(firstName: 'Ada')))->toBeFalse();
});

it('throws on a failed updateCustomer()', function (): void {
    MockClient::global([UpdateCustomer::class => MockResponse::make([
        'success' => false,
        'message' => 'The email field must be a valid email address.',
        'errors' => ['email' => ['The email field must be a valid email address.']],
    ], 422)]);

    /** @var BunceConnector $bunce */
    $bunce = Bunce::getFacadeRoot();

    $bunce->updateCustomer('cust_1', new UpdateCustomerData(email: 'nope'));
})->throws(BunceValidationException::class);

it('rejects unsafe IDs in updateCustomer()', function (string $customerId): void {
    $mockClient = MockClient::global([UpdateCustomer::class => MockResponse::make(['success' => true, 'message' => 'Customer updated successfully'])]);

    /** @var BunceConnector $bunce */
    $bunce = Bunce::getFacadeRoot();

    expect(fn () => $bunce->updateCustomer($customerId, new UpdateCustomerData(firstName: 'Ada')))->toThrow(InvalidPathSegmentException::class);

    $mockClient->assertNothingSent();
})->with(['', 'a/b']);
