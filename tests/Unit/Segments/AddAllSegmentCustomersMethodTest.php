<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Exceptions\BunceValidationException;
use Bunce\Laravel\Exceptions\InvalidPathSegmentException;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Segments\AddAllSegmentCustomers;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('adds all customers to a segment through the facade root', function (): void {
    MockClient::global([
        AddAllSegmentCustomers::class => MockResponse::make([
            'success' => true,
            'message' => 'Customer added to segment successfully',
            'data' => null,
        ]),
    ]);

    // The facade has no @method lines yet (Task 12), so the root is narrowed for PHPStan.
    $bunce = Bunce::getFacadeRoot();
    assert($bunce instanceof BunceConnector);

    expect($bunce->addAllSegmentCustomers('9da67caa-b803-4691-a2b6-bdcd58008aaf'))->toBeTrue();

    MockClient::getGlobal()?->assertSent(function (Request $request, Response $response): bool {
        return $response->getPsrRequest()->getUri()->getPath() === '/v1/segments/9da67caa-b803-4691-a2b6-bdcd58008aaf/all-customers'
            && (string) $response->getPsrRequest()->getBody() === '{}';
    });
});

it('returns false when the API does not report success', function (): void {
    MockClient::global([
        AddAllSegmentCustomers::class => MockResponse::make(['success' => false, 'message' => 'Nothing was added', 'data' => null]),
    ]);

    $bunce = Bunce::getFacadeRoot();
    assert($bunce instanceof BunceConnector);

    expect($bunce->addAllSegmentCustomers('seg_1'))->toBeFalse();
});

it('throws a validation exception when the API rejects the request', function (): void {
    MockClient::global([
        AddAllSegmentCustomers::class => MockResponse::make(['success' => false, 'message' => 'The given data was invalid.'], 422),
    ]);

    $bunce = Bunce::getFacadeRoot();
    assert($bunce instanceof BunceConnector);

    $bunce->addAllSegmentCustomers('seg_1');
})->throws(BunceValidationException::class, 'The given data was invalid.');

it('rejects unsafe segment IDs before it sends a request', function (string $segmentId): void {
    $mockClient = MockClient::global([
        AddAllSegmentCustomers::class => MockResponse::make(['success' => true, 'data' => null]),
    ]);

    $bunce = Bunce::getFacadeRoot();
    assert($bunce instanceof BunceConnector);

    expect(fn () => $bunce->addAllSegmentCustomers($segmentId))->toThrow(InvalidPathSegmentException::class);

    $mockClient->assertNothingSent();
})->with(['empty' => '', 'blank' => ' ', 'dot' => '.', 'double dot' => '..', 'slash' => 'a/b']);
