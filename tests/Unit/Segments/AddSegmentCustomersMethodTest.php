<?php

declare(strict_types=1);

use Bunce\Laravel\DataTransferObjects\Customers\CustomerData;
use Bunce\Laravel\DataTransferObjects\Customers\DeviceData;
use Bunce\Laravel\Enums\DeviceType;
use Bunce\Laravel\Exceptions\BunceValidationException;
use Bunce\Laravel\Exceptions\InvalidPathSegmentException;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Segments\AddSegmentCustomers;
use Illuminate\Support\Collection;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('adds customers to a segment through the facade root', function (): void {
    MockClient::global([
        AddSegmentCustomers::class => MockResponse::make([
            'success' => true,
            'message' => 'Customer added to segment successfully',
            'data' => null,
        ]),
    ]);

    $added = Bunce::addSegmentCustomers('9da67caa-b803-4691-a2b6-bdcd58008aaf', collect([
        new CustomerData(
            email: 'abdul@gmail.com',
            firstName: 'Abdul',
            devices: [new DeviceData(DeviceType::IOS, '111118766834283')],
        ),
        new CustomerData(customerId: '8998223462384236'),
    ]));

    expect($added)->toBeTrue();

    MockClient::getGlobal()?->assertSent(function (Request $request, Response $response): bool {
        return $response->getPsrRequest()->getUri()->getPath() === '/v1/segments/9da67caa-b803-4691-a2b6-bdcd58008aaf/customers'
            && (string) $response->getPsrRequest()->getBody() === '{"customers":[{"email":"abdul@gmail.com","first_name":"Abdul","devices":[{"device_type":"ios","device_token":"111118766834283"}]},{"customer_id":"8998223462384236"}]}';
    });
});

it('sends the customers as a list when the collection has gaps in its keys', function (): void {
    MockClient::global([
        AddSegmentCustomers::class => MockResponse::make(['success' => true, 'data' => null]),
    ]);

    /** @var Collection<int, CustomerData> $customers */
    $customers = collect([
        3 => new CustomerData(customerId: 'cus_3'),
        7 => new CustomerData(customerId: 'cus_7'),
    ]);

    Bunce::addSegmentCustomers('seg_1', $customers);

    MockClient::getGlobal()?->assertSent(function (Request $request, Response $response): bool {
        return (string) $response->getPsrRequest()->getBody() === '{"customers":[{"customer_id":"cus_3"},{"customer_id":"cus_7"}]}';
    });
});

it('sends the customers as a list when the collection has string keys', function (): void {
    MockClient::global([
        AddSegmentCustomers::class => MockResponse::make(['success' => true, 'data' => null]),
    ]);

    /** @var Collection<string, CustomerData> $customers */
    $customers = collect(['ada' => new CustomerData(customerId: 'cus_ada')]);

    Bunce::addSegmentCustomers('seg_1', $customers);

    MockClient::getGlobal()?->assertSent(function (Request $request, Response $response): bool {
        return (string) $response->getPsrRequest()->getBody() === '{"customers":[{"customer_id":"cus_ada"}]}';
    });
});

it('throws a validation exception when the API rejects the customers', function (): void {
    MockClient::global([
        AddSegmentCustomers::class => MockResponse::make([
            'success' => false,
            'message' => 'The given data was invalid.',
            'errors' => ['customers.0.email' => ['The customers.0.email must be a valid email address.']],
        ], 422),
    ]);

    Bunce::addSegmentCustomers('seg_1', collect([new CustomerData(email: 'not-an-email')]));
})->throws(BunceValidationException::class, 'The given data was invalid.');

it('rejects unsafe segment IDs before it sends a request', function (string $segmentId): void {
    $mockClient = MockClient::global([
        AddSegmentCustomers::class => MockResponse::make(['success' => true, 'data' => null]),
    ]);

    expect(fn () => Bunce::addSegmentCustomers($segmentId, collect([new CustomerData(customerId: 'cus_1')])))
        ->toThrow(InvalidPathSegmentException::class);

    $mockClient->assertNothingSent();
})->with(['empty' => '', 'blank' => ' ', 'dot' => '.', 'double dot' => '..', 'slash' => 'a/b']);
