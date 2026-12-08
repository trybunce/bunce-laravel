<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Requests\Attributes\DeleteAttribute;
use Saloon\Contracts\Body\HasBody;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('deletes /attributes/{id} without a body', function (): void {
    $mockClient = new MockClient([
        DeleteAttribute::class => MockResponse::make(['success' => true, 'message' => 'Attribute successfully deleted', 'data' => true]),
    ]);

    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $request = new DeleteAttribute('attr_1');
    $connector->send($request);

    expect($request)->not->toBeInstanceOf(HasBody::class);

    $mockClient->assertSentCount(1);
    $mockClient->assertSent(fn (Request $request, Response $response): bool => $request->getMethod() === Method::DELETE
        && $response->getPendingRequest()->getUri()->getPath() === '/v1/attributes/attr_1'
        && (string) $response->getPsrRequest()->getBody() === '');
});

it('encodes the attribute id in the path', function (): void {
    $mockClient = new MockClient([
        DeleteAttribute::class => MockResponse::make(['success' => true, 'data' => true]),
    ]);

    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new DeleteAttribute('a b@c'));

    $mockClient->assertSent(fn (Request $request, Response $response): bool => $response->getPendingRequest()->getUri()->getPath() === '/v1/attributes/a%20b%40c');
});
