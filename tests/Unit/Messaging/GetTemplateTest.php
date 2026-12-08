<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Requests\Messaging\GetTemplate;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('gets one template from the transactional templates endpoint', function (): void {
    $mockClient = MockClient::global([
        GetTemplate::class => MockResponse::make(['success' => true, 'data' => ['id' => '01jkbxtnaf8z5e1k39444m3m6a']], 200),
    ]);

    (new BunceConnector)->send(new GetTemplate('01jkbxtnaf8z5e1k39444m3m6a'));

    $mockClient->assertSent(function (Request $request, Response $response): bool {
        $uri = $response->getPendingRequest()->getUri();

        return $request->getMethod()->value === 'GET'
            && $uri->getPath() === '/v1/messaging/transactional/templates/01jkbxtnaf8z5e1k39444m3m6a'
            && $uri->getQuery() === ''
            && (string) $response->getPsrRequest()->getBody() === '';
    });
});
