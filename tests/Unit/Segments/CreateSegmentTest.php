<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Requests\Segments\CreateSegment;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('posts the segment to /segments', function (): void {
    $mockClient = new MockClient([MockResponse::make(['success' => true, 'message' => 'Segment created successfully', 'data' => []])]);

    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);
    $connector->send(new CreateSegment(['name' => 'VIPs', 'description' => 'Best customers', 'add_all_customers' => true]));

    $mockClient->assertSent(function (Request $request, Response $response): bool {
        return $request instanceof CreateSegment
            && $request->getMethod() === Method::POST
            && $response->getPendingRequest()->getUri()->getPath() === '/v1/segments'
            && (string) $response->getPsrRequest()->getBody() === '{"name":"VIPs","description":"Best customers","add_all_customers":true}';
    });
});
