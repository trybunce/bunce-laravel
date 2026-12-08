<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Customers\UpdateDeviceData;
use Bunce\Laravel\Enums\DeviceType;
use Bunce\Laravel\Exceptions\BunceValidationException;
use Bunce\Laravel\Exceptions\InvalidPathSegmentException;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Customers\UpdateCustomerDevice;
use Bunce\Laravel\Resources\Customers\Device;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('sends the change to PATCH /customers/{id}/devices', function (): void {
    $mockClient = new MockClient([UpdateCustomerDevice::class => MockResponse::make(['success' => true, 'message' => 'Device updated.', 'data' => []])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new UpdateCustomerDevice('cust_1', new UpdateDeviceData(
        currentDeviceToken: 'old-token',
        deviceType: DeviceType::IOS,
        deviceToken: 'new-token',
    )));

    $mockClient->assertSent(fn (Request $request, Response $response): bool => $request->getMethod() === Method::PATCH
        && $response->getPendingRequest()->getUri()->getPath() === '/v1/customers/cust_1/devices'
        && $response->getPendingRequest()->getUri()->getQuery() === ''
        && (string) $response->getPsrRequest()->getBody() === '{"current_device_token":"old-token","device_type":"ios","device_token":"new-token"}');
});

it('sends only the current device token when nothing else changes', function (): void {
    $mockClient = new MockClient([UpdateCustomerDevice::class => MockResponse::make(['success' => true, 'message' => 'Device updated.', 'data' => []])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new UpdateCustomerDevice('cust_1', new UpdateDeviceData(currentDeviceToken: 'old-token')));

    $mockClient->assertSent(fn (Request $request, Response $response): bool => (string) $response->getPsrRequest()->getBody() === '{"current_device_token":"old-token"}');
});

it('encodes the customer ID in the path', function (): void {
    $mockClient = new MockClient([UpdateCustomerDevice::class => MockResponse::make(['success' => true, 'message' => 'Device updated.', 'data' => []])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new UpdateCustomerDevice('a b@c', new UpdateDeviceData(currentDeviceToken: 'old-token')));

    $mockClient->assertSent(fn (Request $request, Response $response): bool => $response->getPendingRequest()->getUri()->getPath() === '/v1/customers/a%20b%40c/devices');
});

it('maps the response to a Device', function (): void {
    $mockClient = new MockClient([UpdateCustomerDevice::class => MockResponse::make([
        'success' => true,
        'message' => 'Device updated successfully.',
        'data' => ['device_id' => 'dev_1', 'device_type' => 'ios', 'token' => 'new-token', 'created_at' => '2023-12-17T08:45:52Z'],
    ])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $request = new UpdateCustomerDevice('cust_1', new UpdateDeviceData(currentDeviceToken: 'old-token', deviceToken: 'new-token'));
    $device = $request->createDtoFromResponse($connector->send($request));

    expect($device->deviceId)->toBe('dev_1')
        ->and($device->deviceType)->toBe('ios')
        ->and($device->token)->toBe('new-token')
        ->and($device->createdAt)->toBe('2023-12-17T08:45:52Z');
});

it('updates a device through the facade', function (): void {
    $mockClient = MockClient::global([UpdateCustomerDevice::class => MockResponse::make([
        'success' => true,
        'message' => 'Device updated successfully.',
        'data' => ['device_id' => 'dev_1', 'device_type' => 'android', 'token' => 'new-token', 'created_at' => '2023-12-17T08:45:52Z'],
    ])]);

    /** @var BunceConnector $bunce */
    $bunce = Bunce::getFacadeRoot();

    $device = $bunce->updateCustomerDevice('cust_1', new UpdateDeviceData(currentDeviceToken: 'old-token', deviceType: DeviceType::ANDROID, deviceToken: 'new-token'));

    expect($device)->toBeInstanceOf(Device::class)
        ->and($device->deviceId)->toBe('dev_1')
        ->and($device->deviceType)->toBe('android')
        ->and($device->token)->toBe('new-token');

    $mockClient->assertSent(fn (Request $request, Response $response): bool => (string) $response->getPsrRequest()->getBody() === '{"current_device_token":"old-token","device_type":"android","device_token":"new-token"}');
});

it('throws on a failed updateCustomerDevice()', function (): void {
    MockClient::global([UpdateCustomerDevice::class => MockResponse::make([
        'success' => false,
        'message' => 'The current device token field is required.',
        'errors' => ['current_device_token' => ['The current device token field is required.']],
    ], 422)]);

    /** @var BunceConnector $bunce */
    $bunce = Bunce::getFacadeRoot();

    $bunce->updateCustomerDevice('cust_1', new UpdateDeviceData(currentDeviceToken: ''));
})->throws(BunceValidationException::class);

it('rejects unsafe IDs in updateCustomerDevice()', function (string $customerId): void {
    $mockClient = MockClient::global([UpdateCustomerDevice::class => MockResponse::make(['success' => true, 'message' => 'Device updated.', 'data' => []])]);

    /** @var BunceConnector $bunce */
    $bunce = Bunce::getFacadeRoot();

    expect(fn () => $bunce->updateCustomerDevice($customerId, new UpdateDeviceData(currentDeviceToken: 'old-token')))
        ->toThrow(InvalidPathSegmentException::class);

    $mockClient->assertNothingSent();
})->with(['', 'a/b']);
