<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Requests\Segments\UpdateSegment;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('patches /segments/{id} with the changed fields', function (): void {
    $mockClient = new MockClient([MockResponse::make(['success' => true, 'message' => 'Segment updated successfully', 'data' => []])]);

    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);
    $connector->send(new UpdateSegment('9da67caa-b803-4691-a2b6-bdcd58008aaf', [
        'name' => 'New Segment Name',
        'description' => 'Updated Segment Description',
    ]));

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
    $connector->send(new UpdateSegment('a b@c', ['name' => 'VIPs']));

    $mockClient->assertSent(function (Request $request, Response $response): bool {
        return $response->getPsrRequest()->getUri()->getPath() === '/v1/segments/a%20b%40c';
    });
});
