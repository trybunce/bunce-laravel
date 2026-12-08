<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Segments\UpdateSegmentData;
use Bunce\Laravel\Enums\SegmentType;
use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Requests\Segments\UpdateSegment;
use Bunce\Laravel\Resources\Segments\Segment;
use Bunce\Laravel\Tests\Support\PlainConnector;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('patches /segments/{id} with the changed fields', function (): void {
    $mockClient = new MockClient([MockResponse::make(['success' => true, 'message' => 'Segment updated successfully', 'data' => []])]);

    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);
    $connector->send(new UpdateSegment('9da67caa-b803-4691-a2b6-bdcd58008aaf', new UpdateSegmentData(
        name: 'New Segment Name',
        description: 'Updated Segment Description',
    )));

    $mockClient->assertSent(function (Request $request, Response $response): bool {
        return $request instanceof UpdateSegment
            && $request->getMethod() === Method::PATCH
            && $response->getPsrRequest()->getUri()->getPath() === '/v1/segments/9da67caa-b803-4691-a2b6-bdcd58008aaf'
            && (string) $response->getPsrRequest()->getBody() === '{"name":"New Segment Name","description":"Updated Segment Description"}';
    });
});

it('encodes the segment ID in the path', function (): void {
    $mockClient = new MockClient([MockResponse::make(['success' => true, 'data' => []])]);

    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);
    $connector->send(new UpdateSegment('a b@c', new UpdateSegmentData(name: 'VIPs')));

    $mockClient->assertSent(function (Request $request, Response $response): bool {
        return $response->getPsrRequest()->getUri()->getPath() === '/v1/segments/a%20b%40c';
    });
});

it('maps the response to a Segment', function (): void {
    $connector = new BunceConnector;
    $connector->withMockClient(new MockClient([MockResponse::make([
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
    ])]));

    $request = new UpdateSegment('9da67caa-b803-4691-a2b6-bdcd58008aaf', new UpdateSegmentData(name: 'New Segment Name'));
    $segment = $request->createDtoFromResponse($connector->send($request));

    expect($segment)->toBeInstanceOf(Segment::class)
        ->and($segment->name)->toBe('New Segment Name')
        ->and($segment->description)->toBe('Updated Segment Description')
        ->and($segment->type)->toBe(SegmentType::MANUAL)
        ->and($segment->allCustomers)->toBeTrue();
});

it('refuses a response that did not come from the Bunce connector', function (): void {
    (new UpdateSegment('seg_1', new UpdateSegmentData(name: 'VIPs')))->createDtoFromResponse(
        PlainConnector::respond(['success' => true, 'data' => ['id' => 'seg_1', 'name' => 'VIPs']], 200),
    );
})->throws(BunceException::class, 'The response was not sent through the BunceConnector.');
