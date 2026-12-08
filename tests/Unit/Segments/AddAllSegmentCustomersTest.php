<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Requests\Segments\AddAllSegmentCustomers;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('posts an empty JSON object to /segments/{id}/all-customers', function (): void {
    $mockClient = new MockClient([MockResponse::make(['success' => true, 'message' => 'Customer added to segment successfully', 'data' => null])]);

    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);
    $connector->send(new AddAllSegmentCustomers('9da67caa-b803-4691-a2b6-bdcd58008aaf'));

    $mockClient->assertSent(function (Request $request, Response $response): bool {
        return $request instanceof AddAllSegmentCustomers
            && $request->getMethod() === Method::POST
            && $response->getPsrRequest()->getUri()->getPath() === '/v1/segments/9da67caa-b803-4691-a2b6-bdcd58008aaf/all-customers'
            && (string) $response->getPsrRequest()->getBody() === '{}'
            && $response->getPsrRequest()->getHeaderLine('Content-Type') === 'application/json';
    });
});

it('encodes the segment ID in the path', function (): void {
    $mockClient = new MockClient([MockResponse::make(['success' => true, 'data' => null])]);

    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);
    $connector->send(new AddAllSegmentCustomers('a b@c'));

    $mockClient->assertSent(function (Request $request, Response $response): bool {
        return $response->getPsrRequest()->getUri()->getPath() === '/v1/segments/a%20b%40c/all-customers';
    });
});
