<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Enums\SegmentType;
use Bunce\Laravel\Exceptions\BunceNotFoundException;
use Bunce\Laravel\Exceptions\InvalidPathSegmentException;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Segments\GetSegment;
use Bunce\Laravel\Resources\Segments\Segment;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('gets a segment through the facade root', function (): void {
    MockClient::global([
        GetSegment::class => MockResponse::make([
            'success' => true,
            'message' => 'Segment details',
            'data' => [
                'id' => '9da67caa-b803-4691-a2b6-bdcd58008aaf',
                'name' => 'My Test Segment',
                'description' => 'API Test Segment',
                'conditions' => null,
                'type' => 'automatic',
                'all_customers' => 1,
                'customers_count' => 4,
                'created_at' => '2024-12-05 08:30:16',
            ],
        ]),
    ]);

    // The facade has no @method lines yet (Task 12), so the root is narrowed for PHPStan.
    $bunce = Bunce::getFacadeRoot();
    assert($bunce instanceof BunceConnector);

    $segment = $bunce->getSegment('9da67caa-b803-4691-a2b6-bdcd58008aaf');

    expect($segment)->toBeInstanceOf(Segment::class)
        ->and($segment->name)->toBe('My Test Segment')
        ->and($segment->type)->toBe(SegmentType::AUTOMATIC)
        ->and($segment->allCustomers)->toBeTrue()
        ->and($segment->customersCount)->toBe(4);

    MockClient::getGlobal()?->assertSent(function (Request $request, Response $response): bool {
        return $response->getPsrRequest()->getUri()->getPath() === '/v1/segments/9da67caa-b803-4691-a2b6-bdcd58008aaf';
    });
});

it('throws a not found exception when the segment does not exist', function (): void {
    MockClient::global([
        GetSegment::class => MockResponse::make(['success' => false, 'message' => 'Segment not found'], 404),
    ]);

    $bunce = Bunce::getFacadeRoot();
    assert($bunce instanceof BunceConnector);

    $bunce->getSegment('missing');
})->throws(BunceNotFoundException::class, 'Segment not found');

it('rejects unsafe segment IDs before it sends a request', function (string $segmentId): void {
    $mockClient = MockClient::global([
        GetSegment::class => MockResponse::make(['success' => true, 'data' => []]),
    ]);

    $bunce = Bunce::getFacadeRoot();
    assert($bunce instanceof BunceConnector);

    expect(fn () => $bunce->getSegment($segmentId))->toThrow(InvalidPathSegmentException::class);

    $mockClient->assertNothingSent();
})->with(['empty' => '', 'blank' => ' ', 'dot' => '.', 'double dot' => '..', 'slash' => 'a/b']);
