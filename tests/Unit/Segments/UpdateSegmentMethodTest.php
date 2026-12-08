<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Segments\UpdateSegmentData;
use Bunce\Laravel\Enums\SegmentType;
use Bunce\Laravel\Exceptions\BunceValidationException;
use Bunce\Laravel\Exceptions\InvalidPathSegmentException;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Segments\UpdateSegment;
use Bunce\Laravel\Resources\Segments\Segment;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('updates a segment through the facade root', function (): void {
    MockClient::global([
        UpdateSegment::class => MockResponse::make([
            'success' => true,
            'message' => 'Segment updated successfully',
            'data' => [
                'id' => '9da67caa-b803-4691-a2b6-bdcd58008aaf',
                'name' => 'New Segment Name',
                'description' => 'Updated Segment Description',
                'conditions' => null,
                'type' => 'manual',
                'all_customers' => 1,
                'created_at' => '2024-12-05 08:30:16',
            ],
        ]),
    ]);

    // The facade has no @method lines yet (Task 12), so the root is narrowed for PHPStan.
    $bunce = Bunce::getFacadeRoot();
    assert($bunce instanceof BunceConnector);

    $segment = $bunce->updateSegment(
        '9da67caa-b803-4691-a2b6-bdcd58008aaf',
        new UpdateSegmentData(name: 'New Segment Name', description: 'Updated Segment Description'),
    );

    expect($segment)->toBeInstanceOf(Segment::class)
        ->and($segment->name)->toBe('New Segment Name')
        ->and($segment->description)->toBe('Updated Segment Description')
        ->and($segment->type)->toBe(SegmentType::MANUAL);

    MockClient::getGlobal()?->assertSent(function (Request $request, Response $response): bool {
        return $response->getPsrRequest()->getUri()->getPath() === '/v1/segments/9da67caa-b803-4691-a2b6-bdcd58008aaf'
            && (string) $response->getPsrRequest()->getBody() === '{"name":"New Segment Name","description":"Updated Segment Description"}';
    });
});

it('throws a validation exception when the API rejects the update', function (): void {
    MockClient::global([
        UpdateSegment::class => MockResponse::make([
            'success' => false,
            'message' => 'The given data was invalid.',
            'errors' => ['name' => ['The name must be a string.']],
        ], 422),
    ]);

    $bunce = Bunce::getFacadeRoot();
    assert($bunce instanceof BunceConnector);

    $bunce->updateSegment('seg_1', new UpdateSegmentData(name: 'VIPs'));
})->throws(BunceValidationException::class, 'The given data was invalid.');

it('rejects unsafe segment IDs before it sends a request', function (string $segmentId): void {
    $mockClient = MockClient::global([
        UpdateSegment::class => MockResponse::make(['success' => true, 'data' => []]),
    ]);

    $bunce = Bunce::getFacadeRoot();
    assert($bunce instanceof BunceConnector);

    expect(fn () => $bunce->updateSegment($segmentId, new UpdateSegmentData(name: 'VIPs')))
        ->toThrow(InvalidPathSegmentException::class);

    $mockClient->assertNothingSent();
})->with(['empty' => '', 'blank' => ' ', 'dot' => '.', 'double dot' => '..', 'slash' => 'a/b']);
