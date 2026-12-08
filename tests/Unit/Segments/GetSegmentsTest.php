<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Enums\SegmentType;
use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Requests\Segments\GetSegments;
use Bunce\Laravel\Resources\Segments\Segment;
use Bunce\Laravel\Tests\Support\PlainConnector;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('gets /segments with the page and the page size', function (): void {
    $mockClient = new MockClient([MockResponse::make(['success' => true, 'message' => 'Segments', 'data' => []])]);

    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);
    $connector->send(new GetSegments(page: 2, perPage: 10));

    $mockClient->assertSent(function (Request $request, Response $response): bool {
        $uri = $response->getPsrRequest()->getUri();

        return $request instanceof GetSegments
            && $request->getMethod() === Method::GET
            && $uri->getPath() === '/v1/segments'
            && $uri->getQuery() === 'page=2&per_page=10';
    });
});

it('sends only the query values that are set', function (): void {
    $mockClient = new MockClient([
        MockResponse::make(['success' => true, 'data' => []]),
        MockResponse::make(['success' => true, 'data' => []]),
    ]);

    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);
    $connector->send(new GetSegments(page: 3));
    $connector->send(new GetSegments(perPage: 50));

    $queries = array_map(
        fn (Response $response): string => $response->getPsrRequest()->getUri()->getQuery(),
        $mockClient->getRecordedResponses(),
    );

    expect($queries)->toBe(['page=3', 'per_page=50']);
});

it('maps the response to a list of Segments', function (): void {
    $connector = new BunceConnector;
    $connector->withMockClient(new MockClient([MockResponse::make([
        'success' => true,
        'message' => 'Segments',
        'data' => [
            [
                'id' => '9da67caa-b803-4691-a2b6-bdcd58008aaf',
                'name' => 'My Test Segment',
                'description' => 'API Test Segment',
                'conditions' => null,
                'type' => 'automatic',
                'all_customers' => 1,
                'created_at' => '2024-12-05 08:30:16',
            ],
            [
                'id' => '9da4626c-c2ef-4565-8c93-b2bbe6d98907',
                'name' => 'Test Segment from API II',
                'description' => 'This is a new Segment from API II',
                'conditions' => null,
                'type' => 'manual',
                'all_customers' => 0,
                'created_at' => '2024-12-04 07:25:14',
            ],
        ],
    ])]));

    $request = new GetSegments;
    $segments = $request->createDtoFromResponse($connector->send($request));

    expect($segments)->toHaveCount(2)
        ->and($segments[0])->toBeInstanceOf(Segment::class)
        ->and($segments[0]->id)->toBe('9da67caa-b803-4691-a2b6-bdcd58008aaf')
        ->and($segments[0]->type)->toBe(SegmentType::AUTOMATIC)
        ->and($segments[0]->allCustomers)->toBeTrue()
        ->and($segments[1]->name)->toBe('Test Segment from API II')
        ->and($segments[1]->type)->toBe(SegmentType::MANUAL)
        ->and($segments[1]->allCustomers)->toBeFalse();
});

it('maps an empty list', function (): void {
    $connector = new BunceConnector;
    $connector->withMockClient(new MockClient([MockResponse::make(['success' => true, 'message' => 'Segments', 'data' => []])]));

    $request = new GetSegments;

    expect($request->createDtoFromResponse($connector->send($request)))->toBe([]);
});

it('refuses a response that did not come from the Bunce connector', function (): void {
    (new GetSegments)->createDtoFromResponse(PlainConnector::respond(['success' => true, 'data' => []], 200));
})->throws(BunceException::class, 'The response was not sent through the BunceConnector.');
