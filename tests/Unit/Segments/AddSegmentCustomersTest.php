<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Requests\Segments\AddSegmentCustomers;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('posts the customers to /segments/{id}/customers', function (): void {
    $mockClient = new MockClient([MockResponse::make(['success' => true, 'message' => 'Customer added to segment successfully', 'data' => null])]);

    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);
    $connector->send(new AddSegmentCustomers('9da67caa-b803-4691-a2b6-bdcd58008aaf', [
        [
            'first_name' => 'Abdul',
            'email' => 'abdul@gmail.com',
            'devices' => [['device_type' => 'ios', 'device_token' => '111118766834283']],
        ],
        ['customer_id' => '8998223462384236'],
    ]));

    $mockClient->assertSent(function (Request $request, Response $response): bool {
        return $request instanceof AddSegmentCustomers
            && $request->getMethod() === Method::POST
            && $response->getPsrRequest()->getUri()->getPath() === '/v1/segments/9da67caa-b803-4691-a2b6-bdcd58008aaf/customers'
            && (string) $response->getPsrRequest()->getBody() === '{"customers":[{"first_name":"Abdul","email":"abdul@gmail.com","devices":[{"device_type":"ios","device_token":"111118766834283"}]},{"customer_id":"8998223462384236"}]}';
    });
});

it('encodes the segment ID in the path', function (): void {
    $mockClient = new MockClient([MockResponse::make(['success' => true, 'data' => null])]);

    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);
    $connector->send(new AddSegmentCustomers('a b@c', [['email' => 'ada@example.test']]));

    $mockClient->assertSent(function (Request $request, Response $response): bool {
        return $response->getPsrRequest()->getUri()->getPath() === '/v1/segments/a%20b%40c/customers';
    });
});
