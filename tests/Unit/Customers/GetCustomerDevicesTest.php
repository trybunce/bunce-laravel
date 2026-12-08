<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Exceptions\BunceNotFoundException;
use Bunce\Laravel\Exceptions\InvalidPathSegmentException;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Customers\GetCustomerDevices;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('sends GET /customers/{id}/devices', function (): void {
    $mockClient = new MockClient([GetCustomerDevices::class => MockResponse::make(['success' => true, 'message' => 'Devices fetched.', 'data' => []])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new GetCustomerDevices('cust_1'));

    $mockClient->assertSent(fn (Request $request, Response $response): bool => $request->getMethod() === Method::GET
        && $response->getPendingRequest()->getUri()->getPath() === '/v1/customers/cust_1/devices'
        && $response->getPendingRequest()->getUri()->getQuery() === ''
        && (string) $response->getPsrRequest()->getBody() === '');
});

it('encodes the customer ID in the path', function (): void {
    $mockClient = new MockClient([GetCustomerDevices::class => MockResponse::make(['success' => true, 'message' => 'Devices fetched.', 'data' => []])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new GetCustomerDevices('a b@c'));

    $mockClient->assertSent(fn (Request $request, Response $response): bool => $response->getPendingRequest()->getUri()->getPath() === '/v1/customers/a%20b%40c/devices');
});

it('maps the response to a list of Device', function (): void {
    $mockClient = new MockClient([GetCustomerDevices::class => MockResponse::make([
        'success' => true,
        'message' => 'Devices fetched successfully.',
        'data' => [
            ['device_id' => 'dev_1', 'device_type' => 'ios', 'token' => 'token-1', 'created_at' => '2023-12-17T08:45:52Z'],
            ['device_id' => 'dev_2', 'device_type' => 'windows', 'token' => 'token-2', 'created_at' => '2023-12-17T08:45:53Z'],
        ],
    ])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $request = new GetCustomerDevices('cust_1');
    $devices = $request->createDtoFromResponse($connector->send($request));

    expect($devices)->toHaveCount(2)
        ->and($devices[0]->deviceId)->toBe('dev_1')
        ->and($devices[0]->deviceType)->toBe('ios')
        ->and($devices[1]->deviceType)->toBe('windows')
        ->and($devices[1]->token)->toBe('token-2');
});

it('maps a customer without devices to an empty list', function (): void {
    $mockClient = new MockClient([GetCustomerDevices::class => MockResponse::make(['success' => true, 'message' => 'Devices fetched.', 'data' => []])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $request = new GetCustomerDevices('cust_1');

    expect($request->createDtoFromResponse($connector->send($request)))->toBe([]);
});

it('gets the devices of a customer through the facade', function (): void {
    $mockClient = MockClient::global([GetCustomerDevices::class => MockResponse::make([
        'success' => true,
        'message' => 'Devices fetched successfully.',
        'data' => [['device_id' => 'dev_1', 'device_type' => 'ios', 'token' => 'token-1', 'created_at' => '2023-12-17T08:45:52Z']],
    ])]);

    /** @var BunceConnector $bunce */
    $bunce = Bunce::getFacadeRoot();

    $devices = $bunce->getCustomerDevices('cust_1');

    expect($devices)->toHaveCount(1)
        ->and($devices[0]->deviceId)->toBe('dev_1')
        ->and($devices[0]->token)->toBe('token-1');

    $mockClient->assertSent(fn (Request $request, Response $response): bool => $response->getPendingRequest()->getUri()->getPath() === '/v1/customers/cust_1/devices');
});

it('throws on a failed getCustomerDevices()', function (): void {
    MockClient::global([GetCustomerDevices::class => MockResponse::make([
        'success' => false,
        'message' => 'Customer not found.',
    ], 404)]);

    /** @var BunceConnector $bunce */
    $bunce = Bunce::getFacadeRoot();

    $bunce->getCustomerDevices('missing');
})->throws(BunceNotFoundException::class);

it('rejects unsafe IDs in getCustomerDevices()', function (string $customerId): void {
    $mockClient = MockClient::global([GetCustomerDevices::class => MockResponse::make(['success' => true, 'message' => 'Devices fetched.', 'data' => []])]);

    /** @var BunceConnector $bunce */
    $bunce = Bunce::getFacadeRoot();

    expect(fn () => $bunce->getCustomerDevices($customerId))->toThrow(InvalidPathSegmentException::class);

    $mockClient->assertNothingSent();
})->with(['', 'a/b']);
