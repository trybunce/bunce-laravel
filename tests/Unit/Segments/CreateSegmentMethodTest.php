<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Segments\CreateSegmentData;
use Bunce\Laravel\Enums\SegmentType;
use Bunce\Laravel\Exceptions\BunceValidationException;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Segments\CreateSegment;
use Bunce\Laravel\Resources\Segments\Segment;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('creates a segment through the facade root', function (): void {
    MockClient::global([
        CreateSegment::class => MockResponse::make([
            'success' => true,
            'message' => 'Segment created successfully',
            'data' => [
                'id' => '9da67caa-b803-4691-a2b6-bdcd58008aaf',
                'name' => 'My Test Segment',
                'description' => 'API Test Segment',
                'conditions' => null,
                'type' => 'automatic',
                'all_customers' => 1,
                'created_at' => '2024-12-05 08:30:16',
            ],
        ], 201),
    ]);

    // The facade has no @method lines yet (Task 12), so the root is narrowed for PHPStan.
    $bunce = Bunce::getFacadeRoot();
    assert($bunce instanceof BunceConnector);

    $segment = $bunce->createSegment(new CreateSegmentData(
        name: 'My Test Segment',
        description: 'API Test Segment',
        addAllCustomers: true,
    ));

    expect($segment)->toBeInstanceOf(Segment::class)
        ->and($segment->id)->toBe('9da67caa-b803-4691-a2b6-bdcd58008aaf')
        ->and($segment->name)->toBe('My Test Segment')
        ->and($segment->type)->toBe(SegmentType::AUTOMATIC)
        ->and($segment->allCustomers)->toBeTrue();

    MockClient::getGlobal()?->assertSent(function (Request $request, Response $response): bool {
        return (string) $response->getPsrRequest()->getBody()
            === '{"name":"My Test Segment","description":"API Test Segment","add_all_customers":true}';
    });
});

it('throws a validation exception when the API rejects the segment', function (): void {
    MockClient::global([
        CreateSegment::class => MockResponse::make([
            'success' => false,
            'message' => 'The given data was invalid.',
            'errors' => ['name' => ['The name field is required.']],
        ], 422),
    ]);

    $bunce = Bunce::getFacadeRoot();
    assert($bunce instanceof BunceConnector);

    $bunce->createSegment(new CreateSegmentData(name: ''));
})->throws(BunceValidationException::class, 'The given data was invalid.');
