<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Exceptions\BunceValidationException;
use Bunce\Laravel\Exceptions\InvalidPathSegmentException;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Segments\RemoveSegmentCustomers;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('removes customers from a segment through the facade root', function (): void {
    MockClient::global([
        RemoveSegmentCustomers::class => MockResponse::make([
            'success' => true,
            'message' => 'Customers removed from segment successfully',
            'data' => null,
        ]),
    ]);

    // The facade has no @method lines yet (Task 12), so the root is narrowed for PHPStan.
    $bunce = Bunce::getFacadeRoot();
    assert($bunce instanceof BunceConnector);

    expect($bunce->removeSegmentCustomers('9da67caa-b803-4691-a2b6-bdcd58008aaf', ['979832rh2', '9y39h39bf']))->toBeTrue();

    MockClient::getGlobal()?->assertSent(function (Request $request, Response $response): bool {
        return $response->getPsrRequest()->getUri()->getPath() === '/v1/segments/9da67caa-b803-4691-a2b6-bdcd58008aaf/customers'
            && $response->getPsrRequest()->getMethod() === 'DELETE'
            && (string) $response->getPsrRequest()->getBody() === '{"customers":["979832rh2","9y39h39bf"]}';
    });
});

it('returns false when the API does not report success', function (): void {
    MockClient::global([
        RemoveSegmentCustomers::class => MockResponse::make(['success' => false, 'message' => 'Nothing was removed', 'data' => null]),
    ]);

    $bunce = Bunce::getFacadeRoot();
    assert($bunce instanceof BunceConnector);

    expect($bunce->removeSegmentCustomers('seg_1', ['cus_1']))->toBeFalse();
});

it('throws a validation exception when the API rejects the customers', function (): void {
    MockClient::global([
        RemoveSegmentCustomers::class => MockResponse::make([
            'success' => false,
            'message' => 'The given data was invalid.',
            'errors' => ['customers' => ['The customers field is required.']],
        ], 422),
    ]);

    $bunce = Bunce::getFacadeRoot();
    assert($bunce instanceof BunceConnector);

    $bunce->removeSegmentCustomers('seg_1', []);
})->throws(BunceValidationException::class, 'The given data was invalid.');

it('rejects unsafe segment IDs before it sends a request', function (string $segmentId): void {
    $mockClient = MockClient::global([
        RemoveSegmentCustomers::class => MockResponse::make(['success' => true, 'data' => null]),
    ]);

    $bunce = Bunce::getFacadeRoot();
    assert($bunce instanceof BunceConnector);

    expect(fn () => $bunce->removeSegmentCustomers($segmentId, ['cus_1']))->toThrow(InvalidPathSegmentException::class);

    $mockClient->assertNothingSent();
})->with(['empty' => '', 'blank' => ' ', 'dot' => '.', 'double dot' => '..', 'slash' => 'a/b']);
