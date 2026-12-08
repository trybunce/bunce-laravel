<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Customers\GetCustomersData;
use Bunce\Laravel\Requests\Customers\GetCustomers;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('sends the query to GET /customers', function (): void {
    $mockClient = new MockClient([GetCustomers::class => MockResponse::make(['success' => true, 'message' => 'Customers fetched.', 'data' => ['data' => [], 'meta' => []]])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new GetCustomers(new GetCustomersData(
        perPage: 10,
        cursor: 'abc',
        customerIds: ['cust_1', 'cust_2'],
        emails: ['ada@example.com'],
    )));

    $mockClient->assertSent(fn (Request $request, Response $response): bool => $request->getMethod() === Method::GET
        && $response->getPendingRequest()->getUri()->getPath() === '/v1/customers'
        && $response->getPendingRequest()->getUri()->getQuery() === 'per_page=10&cursor=abc&customer_ids=cust_1%2Ccust_2&emails=ada%40example.com'
        && (string) $response->getPsrRequest()->getBody() === '');
});

it('sends no query without a query object', function (): void {
    $mockClient = new MockClient([GetCustomers::class => MockResponse::make(['success' => true, 'message' => 'Customers fetched.', 'data' => ['data' => [], 'meta' => []]])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new GetCustomers);

    $mockClient->assertSent(fn (Request $request, Response $response): bool => $response->getPendingRequest()->getUri()->getPath() === '/v1/customers'
        && $response->getPendingRequest()->getUri()->getQuery() === '');
});
