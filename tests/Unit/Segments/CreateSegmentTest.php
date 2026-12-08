<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Segments\CreateSegmentData;
use Bunce\Laravel\Enums\SegmentType;
use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Requests\Segments\CreateSegment;
use Bunce\Laravel\Resources\Segments\Segment;
use Bunce\Laravel\Tests\Support\PlainConnector;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('posts the segment to /segments', function (): void {
    $mockClient = new MockClient([MockResponse::make(['success' => true, 'message' => 'Segment created successfully', 'data' => []])]);

    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);
    $connector->send(new CreateSegment(new CreateSegmentData(name: 'VIPs', description: 'Best customers', addAllCustomers: true)));

    $mockClient->assertSent(function (Request $request, Response $response): bool {
        return $request instanceof CreateSegment
            && $request->getMethod() === Method::POST
            && $response->getPendingRequest()->getUri()->getPath() === '/v1/segments'
            && (string) $response->getPsrRequest()->getBody() === '{"name":"VIPs","description":"Best customers","add_all_customers":true}';
    });
});

it('maps the response to a Segment', function (): void {
    $connector = new BunceConnector;
    $connector->withMockClient(new MockClient([MockResponse::make([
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
    ])]));

    $request = new CreateSegment(new CreateSegmentData(name: 'My Test Segment'));
    $segment = $request->createDtoFromResponse($connector->send($request));

    expect($segment)->toBeInstanceOf(Segment::class)
        ->and($segment->id)->toBe('9da67caa-b803-4691-a2b6-bdcd58008aaf')
        ->and($segment->type)->toBe(SegmentType::AUTOMATIC)
        ->and($segment->allCustomers)->toBeTrue();
});

it('refuses a response that did not come from the Bunce connector', function (): void {
    (new CreateSegment(new CreateSegmentData(name: 'VIPs')))->createDtoFromResponse(
        PlainConnector::respond(['success' => true, 'data' => ['id' => 'seg_1', 'name' => 'VIPs']], 200),
    );
})->throws(BunceException::class, 'The response was not sent through the BunceConnector.');
