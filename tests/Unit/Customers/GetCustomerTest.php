<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Requests\Customers\GetCustomer;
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
