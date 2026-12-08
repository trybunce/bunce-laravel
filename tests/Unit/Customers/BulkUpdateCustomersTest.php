<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Customers\BulkUpdateCustomerData;
use Bunce\Laravel\Requests\Customers\BulkUpdateCustomers;
use Illuminate\Support\Collection;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('sends the customers to PUT /customers/bulk-update', function (): void {
    $mockClient = new MockClient([BulkUpdateCustomers::class => MockResponse::make(['success' => true, 'message' => 'Customers updated.', 'data' => []])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new BulkUpdateCustomers(new Collection([
        new BulkUpdateCustomerData(customerId: 'cust_1', firstName: 'Ada'),
        new BulkUpdateCustomerData(customerId: 'cust_2', email: 'alan@example.com', phoneNo: '2'),
    ])));

    $mockClient->assertSent(fn (Request $request, Response $response): bool => $request->getMethod() === Method::PUT
        && $response->getPendingRequest()->getUri()->getPath() === '/v1/customers/bulk-update'
        && $response->getPendingRequest()->getUri()->getQuery() === ''
        && (string) $response->getPsrRequest()->getBody() === '{"customers":[{"customer_id":"cust_1","first_name":"Ada"},{"customer_id":"cust_2","email":"alan@example.com","phone_no":"2"}]}');
});
