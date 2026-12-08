<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Enums\SegmentType;
use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Requests\Segments\GetSegment;
use Bunce\Laravel\Resources\Segments\Segment;
use Bunce\Laravel\Tests\Support\PlainConnector;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('gets /segments/{id}', function (): void {
    $mockClient = new MockClient([MockResponse::make(['success' => true, 'message' => 'Segment details', 'data' => []])]);

    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);
    $connector->send(new GetSegment('9da67caa-b803-4691-a2b6-bdcd58008aaf'));

    $mockClient->assertSent(function (Request $request, Response $response): bool {
        $uri = $response->getPsrRequest()->getUri();

        return $request instanceof GetSegment
            && $request->getMethod() === Method::GET
            && $uri->getPath() === '/v1/segments/9da67caa-b803-4691-a2b6-bdcd58008aaf'
            && $uri->getQuery() === ''
            && (string) $response->getPsrRequest()->getBody() === '';
    });
});

it('encodes the segment ID in the path', function (): void {
    $mockClient = new MockClient([MockResponse::make(['success' => true, 'data' => []])]);

    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);
    $connector->send(new GetSegment('a b@c'));

    $mockClient->assertSent(function (Request $request, Response $response): bool {
        return $response->getPsrRequest()->getUri()->getPath() === '/v1/segments/a%20b%40c';
    });
});

it('maps the response to a Segment', function (): void {
    $connector = new BunceConnector;
    $connector->withMockClient(new MockClient([MockResponse::make([
        'success' => true,
        'message' => 'Segment details',
        'data' => [
            'id' => '9da67caa-b803-4691-a2b6-bdcd58008aaf',
            'name' => 'My Test Segment',
            'description' => 'API Test Segment',
            'conditions' => null,
            'type' => 'automatic',
            'all_customers' => 1,
            'customers_count' => 0,
            'created_at' => '2024-12-05 08:30:16',
        ],
    ])]));

    $request = new GetSegment('9da67caa-b803-4691-a2b6-bdcd58008aaf');
    $segment = $request->createDtoFromResponse($connector->send($request));

    expect($segment)->toBeInstanceOf(Segment::class)
        ->and($segment->id)->toBe('9da67caa-b803-4691-a2b6-bdcd58008aaf')
        ->and($segment->type)->toBe(SegmentType::AUTOMATIC)
        ->and($segment->allCustomers)->toBeTrue()
        ->and($segment->customersCount)->toBe(0);
});

it('refuses a response that did not come from the Bunce connector', function (): void {
    (new GetSegment('seg_1'))->createDtoFromResponse(
        PlainConnector::respond(['success' => true, 'data' => ['id' => 'seg_1', 'name' => 'VIPs']], 200),
    );
})->throws(BunceException::class, 'The response was not sent through the BunceConnector.');
