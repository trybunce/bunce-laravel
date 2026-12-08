<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Attributes\CreateAttributeData;
use Bunce\Laravel\Enums\AttributeDataType;
use Bunce\Laravel\Requests\Attributes\CreateAttribute;
use Saloon\Enums\Method;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('posts the attribute to /attributes', function (): void {
    $mockClient = new MockClient([
        CreateAttribute::class => MockResponse::make([
            'success' => true,
            'message' => 'Attribute created successfully',
            'data' => ['id' => 'attr_1', 'name' => 'Date of Birth', 'data_type' => 'timestamp'],
        ]),
    ]);

    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new CreateAttribute(new CreateAttributeData('Date of Birth', AttributeDataType::TIMESTAMP)));

    $mockClient->assertSentCount(1);
    $mockClient->assertSent(fn (Request $request, Response $response): bool => $request->getMethod() === Method::POST
        && $response->getPendingRequest()->getUri()->getPath() === '/v1/attributes'
        && (string) $response->getPsrRequest()->getBody() === '{"name":"Date of Birth","data_type":"timestamp"}');
});
