<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Customers\DeviceData;
use Bunce\Laravel\Enums\DeviceType;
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
