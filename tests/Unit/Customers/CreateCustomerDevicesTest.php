<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Customers\DeviceData;
use Bunce\Laravel\Enums\DeviceType;
use Bunce\Laravel\Exceptions\BunceValidationException;
use Bunce\Laravel\Exceptions\InvalidPathSegmentException;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Customers\CreateCustomerDevices;
use Illuminate\Support\Collection;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('sends the devices to POST /customers/{id}/devices', function (): void {
    $mockClient = new MockClient([CreateCustomerDevices::class => MockResponse::make(['success' => true, 'message' => 'Devices created.', 'data' => []])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new CreateCustomerDevices('cust_1', new Collection([
        new DeviceData(DeviceType::IOS, 'token-1'),
        new DeviceData('android', 'token-2'),
    ])));

    $mockClient->assertSent(fn (Request $request, Response $response): bool => $request->getMethod() === Method::POST
        && $response->getPendingRequest()->getUri()->getPath() === '/v1/customers/cust_1/devices'
        && $response->getPendingRequest()->getUri()->getQuery() === ''
        && (string) $response->getPsrRequest()->getBody() === '{"devices":[{"device_type":"ios","device_token":"token-1"},{"device_type":"android","device_token":"token-2"}]}');
});

it('encodes the customer ID in the path', function (): void {
    $mockClient = new MockClient([CreateCustomerDevices::class => MockResponse::make(['success' => true, 'message' => 'Devices created.', 'data' => []])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new CreateCustomerDevices('a b@c', new Collection([new DeviceData(DeviceType::IOS, 'token-1')])));

    $mockClient->assertSent(fn (Request $request, Response $response): bool => $response->getPendingRequest()->getUri()->getPath() === '/v1/customers/a%20b%40c/devices');
});

it('maps the response to a list of Device', function (): void {
    $mockClient = new MockClient([CreateCustomerDevices::class => MockResponse::make([
        'success' => true,
        'message' => 'Devices created successfully.',
        'data' => [
            ['device_id' => 'dev_1', 'device_type' => 'ios', 'token' => 'token-1', 'created_at' => '2023-12-17T08:45:52Z'],
            ['device_id' => 'dev_2', 'device_type' => 'android', 'token' => 'token-2', 'created_at' => '2023-12-17T08:45:53Z'],
        ],
    ])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $request = new CreateCustomerDevices('cust_1', new Collection([new DeviceData(DeviceType::IOS, 'token-1')]));
    $devices = $request->createDtoFromResponse($connector->send($request));

    expect($devices)->toHaveCount(2)
        ->and($devices[0]->deviceId)->toBe('dev_1')
        ->and($devices[0]->deviceType)->toBe('ios')
        ->and($devices[0]->token)->toBe('token-1')
        ->and($devices[0]->createdAt)->toBe('2023-12-17T08:45:52Z')
        ->and($devices[1]->deviceId)->toBe('dev_2');
});

it('maps an empty response to an empty list', function (): void {
    $mockClient = new MockClient([CreateCustomerDevices::class => MockResponse::make(['success' => true, 'message' => 'Devices created.', 'data' => []])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $request = new CreateCustomerDevices('cust_1', new Collection([new DeviceData(DeviceType::IOS, 'token-1')]));

    expect($request->createDtoFromResponse($connector->send($request)))->toBe([]);
});

it('creates devices through the facade', function (): void {
    $mockClient = MockClient::global([CreateCustomerDevices::class => MockResponse::make([
        'success' => true,
        'message' => 'Devices created successfully.',
        'data' => [['device_id' => 'dev_1', 'device_type' => 'ios', 'token' => 'token-1', 'created_at' => '2023-12-17T08:45:52Z']],
    ])]);

    /** @var BunceConnector $bunce */
    $bunce = Bunce::getFacadeRoot();

    $devices = $bunce->createCustomerDevices('cust_1', new Collection([new DeviceData(DeviceType::IOS, 'token-1')]));

    expect($devices)->toHaveCount(1)
        ->and($devices[0]->deviceId)->toBe('dev_1')
        ->and($devices[0]->token)->toBe('token-1');

    $mockClient->assertSent(fn (Request $request, Response $response): bool => $response->getPendingRequest()->getUri()->getPath() === '/v1/customers/cust_1/devices');
});

it('throws on a failed createCustomerDevices()', function (): void {
    MockClient::global([CreateCustomerDevices::class => MockResponse::make([
        'success' => false,
        'message' => 'The devices.0.device_type field is invalid.',
        'errors' => ['devices.0.device_type' => ['The devices.0.device_type field is invalid.']],
    ], 422)]);

    /** @var BunceConnector $bunce */
    $bunce = Bunce::getFacadeRoot();

    $bunce->createCustomerDevices('cust_1', new Collection([new DeviceData('palm', 'token-1')]));
})->throws(BunceValidationException::class);

it('rejects unsafe IDs in createCustomerDevices()', function (string $customerId): void {
    $mockClient = MockClient::global([CreateCustomerDevices::class => MockResponse::make(['success' => true, 'message' => 'Devices created.', 'data' => []])]);

    /** @var BunceConnector $bunce */
    $bunce = Bunce::getFacadeRoot();

    expect(fn () => $bunce->createCustomerDevices($customerId, new Collection([new DeviceData(DeviceType::IOS, 'token-1')])))
        ->toThrow(InvalidPathSegmentException::class);

    $mockClient->assertNothingSent();
})->with(['', 'a/b']);
