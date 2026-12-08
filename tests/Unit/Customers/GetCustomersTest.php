<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Customers\GetCustomersData;
use Bunce\Laravel\Exceptions\BunceValidationException;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Customers\GetCustomers;
use Bunce\Laravel\Resources\CursorPage;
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

it('maps the nested response to a CursorPage of Customer', function (): void {
    $mockClient = new MockClient([GetCustomers::class => MockResponse::make([
        'success' => true,
        'message' => 'Customers fetched successfully.',
        'data' => [
            'data' => [
                ['customer_id' => 'cust_1', 'first_name' => 'Ada', 'providers' => 'Paystack', 'devices' => [['device_id' => 'dev_1', 'token' => 'token-1']]],
                ['customer_id' => 'cust_2', 'first_name' => 'Alan', 'providers' => null],
            ],
            'meta' => [
                'has_next_page' => true,
                'has_prev_page' => false,
                'next_page_cursor' => 'cursor-2',
                'prev_page_cursor' => null,
                'per_page' => 2,
            ],
        ],
    ])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $request = new GetCustomers;
    $page = $request->createDtoFromResponse($connector->send($request));

    expect($page)->toHaveCount(2)
        ->and($page->items[0]->customerId)->toBe('cust_1')
        ->and($page->items[0]->providers)->toBe('Paystack')
        ->and($page->items[0]->devices[0]->token)->toBe('token-1')
        ->and($page->items[1]->firstName)->toBe('Alan')
        ->and($page->hasNextPage)->toBeTrue()
        ->and($page->hasPrevPage)->toBeFalse()
        ->and($page->nextCursor)->toBe('cursor-2')
        ->and($page->prevCursor)->toBeNull()
        ->and($page->perPage)->toBe(2);
});

it('maps an empty page', function (): void {
    $mockClient = new MockClient([GetCustomers::class => MockResponse::make([
        'success' => true,
        'message' => 'Customers fetched successfully.',
        'data' => ['data' => [], 'meta' => ['has_next_page' => false, 'has_prev_page' => false, 'next_page_cursor' => null, 'prev_page_cursor' => null, 'per_page' => 15]],
    ])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $request = new GetCustomers;
    $page = $request->createDtoFromResponse($connector->send($request));

    expect($page->items)->toBe([])
        ->and($page->hasNextPage)->toBeFalse()
        ->and($page->perPage)->toBe(15);
});

it('lists customers through the facade', function (): void {
    $mockClient = MockClient::global([GetCustomers::class => MockResponse::make([
        'success' => true,
        'message' => 'Customers fetched successfully.',
        'data' => [
            'data' => [['customer_id' => 'cust_1', 'first_name' => 'Ada']],
            'meta' => ['has_next_page' => false, 'has_prev_page' => false, 'next_page_cursor' => null, 'prev_page_cursor' => null, 'per_page' => 15],
        ],
    ])]);

    /** @var BunceConnector $bunce */
    $bunce = Bunce::getFacadeRoot();

    $page = $bunce->getCustomers(new GetCustomersData(perPage: 15, emails: ['ada@example.com', 'alan@example.com']));

    expect($page)->toBeInstanceOf(CursorPage::class)
        ->and($page)->toHaveCount(1)
        ->and($page->items[0]->customerId)->toBe('cust_1');

    $mockClient->assertSent(fn (Request $request, Response $response): bool => $response->getPendingRequest()->getUri()->getQuery() === 'per_page=15&emails=ada%40example.com%2Calan%40example.com');
});

it('sends no query by default from getCustomers()', function (): void {
    $mockClient = MockClient::global([GetCustomers::class => MockResponse::make([
        'success' => true,
        'message' => 'Customers fetched successfully.',
        'data' => ['data' => [], 'meta' => []],
    ])]);

    /** @var BunceConnector $bunce */
    $bunce = Bunce::getFacadeRoot();

    $bunce->getCustomers();

    $mockClient->assertSent(fn (Request $request, Response $response): bool => $response->getPendingRequest()->getUri()->getPath() === '/v1/customers'
        && $response->getPendingRequest()->getUri()->getQuery() === '');
});

it('throws on a failed getCustomers()', function (): void {
    MockClient::global([GetCustomers::class => MockResponse::make([
        'success' => false,
        'message' => 'The per page field must not be greater than 100.',
        'errors' => ['per_page' => ['The per page field must not be greater than 100.']],
    ], 422)]);

    /** @var BunceConnector $bunce */
    $bunce = Bunce::getFacadeRoot();

    $bunce->getCustomers(new GetCustomersData(perPage: 1000));
})->throws(BunceValidationException::class);
