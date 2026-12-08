<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Requests\Segments\RemoveSegmentCustomers;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('deletes the customers from /segments/{id}/customers with a JSON body', function (): void {
    $mockClient = new MockClient([MockResponse::make(['success' => true, 'message' => 'Customers removed from segment successfully', 'data' => null])]);

    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);
    $connector->send(new RemoveSegmentCustomers('9da67caa-b803-4691-a2b6-bdcd58008aaf', ['979832rh2', 'ada@example.test']));

    $mockClient->assertSent(function (Request $request, Response $response): bool {
        return $request instanceof RemoveSegmentCustomers
            && $request->getMethod() === Method::DELETE
            && $response->getPsrRequest()->getUri()->getPath() === '/v1/segments/9da67caa-b803-4691-a2b6-bdcd58008aaf/customers'
            && (string) $response->getPsrRequest()->getBody() === '{"customers":["979832rh2","ada@example.test"]}'
            && $response->getPsrRequest()->getHeaderLine('Content-Type') === 'application/json';
    });
});

it('encodes the segment ID in the path', function (): void {
    $mockClient = new MockClient([MockResponse::make(['success' => true, 'data' => null])]);

    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);
    $connector->send(new RemoveSegmentCustomers('a b@c', ['cus_1']));

    $mockClient->assertSent(function (Request $request, Response $response): bool {
        return $response->getPsrRequest()->getUri()->getPath() === '/v1/segments/a%20b%40c/customers';
    });
});
