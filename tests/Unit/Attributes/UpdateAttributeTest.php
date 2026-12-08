<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Attributes\UpdateAttributeData;
use Bunce\Laravel\Enums\AttributeDataType;
use Bunce\Laravel\Requests\Attributes\UpdateAttribute;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

function updateAttributeMock(): MockClient
{
    return new MockClient([
        UpdateAttribute::class => MockResponse::make([
            'success' => true,
            'message' => 'Attribute updated successfully',
            'data' => ['id' => 'attr_1', 'name' => 'Birthday', 'data_type' => 'text'],
        ]),
    ]);
}

it('patches /attributes/{id} with the changed fields', function (): void {
    $mockClient = updateAttributeMock();

    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new UpdateAttribute('attr_1', new UpdateAttributeData('Birthday', AttributeDataType::TEXT)));

    $mockClient->assertSentCount(1);
    $mockClient->assertSent(fn (Request $request, Response $response): bool => $request->getMethod() === Method::PATCH
        && $response->getPendingRequest()->getUri()->getPath() === '/v1/attributes/attr_1'
        && $response->getPsrRequest()->getHeaderLine('Content-Type') === 'application/json'
        && (string) $response->getPsrRequest()->getBody() === '{"name":"Birthday","data_type":"text"}');
});

it('sends only the fields that are set', function (): void {
    $mockClient = updateAttributeMock();

    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new UpdateAttribute('attr_1', new UpdateAttributeData(name: 'Birthday')));

    $mockClient->assertSent(fn (Request $request, Response $response): bool => (string) $response->getPsrRequest()->getBody() === '{"name":"Birthday"}');
});

it('sends an empty update as {}', function (): void {
    $mockClient = updateAttributeMock();

    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new UpdateAttribute('attr_1', new UpdateAttributeData));

    $mockClient->assertSent(fn (Request $request, Response $response): bool => (string) $response->getPsrRequest()->getBody() === '{}');
});

it('encodes the attribute id in the path', function (): void {
    $mockClient = updateAttributeMock();

    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new UpdateAttribute('a b@c', new UpdateAttributeData(name: 'Birthday')));

    $mockClient->assertSent(fn (Request $request, Response $response): bool => $response->getPendingRequest()->getUri()->getPath() === '/v1/attributes/a%20b%40c');
});

it('maps the response to an Attribute', function (): void {
    $connector = new BunceConnector;
    $connector->withMockClient(updateAttributeMock());

    $request = new UpdateAttribute('attr_1', new UpdateAttributeData('Birthday', AttributeDataType::TEXT));
    $attribute = $request->createDtoFromResponse($connector->send($request));

    expect($attribute->id)->toBe('attr_1')
        ->and($attribute->name)->toBe('Birthday')
        ->and($attribute->dataType)->toBe(AttributeDataType::TEXT);
});
