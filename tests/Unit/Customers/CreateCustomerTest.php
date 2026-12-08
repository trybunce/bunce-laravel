<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Customers\CreateCustomerData;
use Bunce\Laravel\DataTransferObjects\Customers\DeviceData;
use Bunce\Laravel\Enums\DeviceType;
use Bunce\Laravel\Requests\Customers\CreateCustomer;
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
