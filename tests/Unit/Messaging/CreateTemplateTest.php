<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Messaging\CreateTemplateData;
use Bunce\Laravel\Enums\TemplateChannel;
use Bunce\Laravel\Requests\Messaging\CreateTemplate;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('posts the template to the transactional templates endpoint', function (): void {
    $mockClient = MockClient::global([
        CreateTemplate::class => MockResponse::make([
            'success' => true,
            'data' => ['id' => '01jkbxtnaf8z5e1k39444m3m6a'],
            'message' => 'Template created successfully.',
        ], 200),
    ]);

    (new BunceConnector)->send(new CreateTemplate(new CreateTemplateData(
        subject: 'Mobile Verification Code',
        message: 'Your verification code is {{code}}',
        channel: TemplateChannel::SMS,
    )));

    $mockClient->assertSent(function (Request $request, Response $response): bool {
        $pendingRequest = $response->getPendingRequest();

        return $request->getMethod()->value === 'POST'
            && $pendingRequest->getUri()->getPath() === '/v1/messaging/transactional/templates'
            && $pendingRequest->getUri()->getQuery() === ''
            && (string) $response->getPsrRequest()->getBody() === '{"subject":"Mobile Verification Code","message":"Your verification code is {{code}}","channel":"sms"}';
    });
});
