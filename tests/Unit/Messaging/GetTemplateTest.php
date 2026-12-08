<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Enums\TemplateChannel;
use Bunce\Laravel\Requests\Messaging\GetTemplate;
use Bunce\Laravel\Resources\Messaging\Template;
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

it('maps the response to a Template', function (): void {
    MockClient::global([
        GetTemplate::class => MockResponse::make([
            'success' => true,
            'data' => [
                'id' => '01jkbxtnaf8z5e1k39444m3m6a',
                'subject' => 'Mobile Verification Code',
                'message' => 'Your verification code is {{code}}',
                'channel' => 'sms',
                'created_at' => '2025-02-05T20:46:34.000000Z',
                'updated_at' => '2025-02-05T20:46:34.000000Z',
            ],
            'message' => 'Template retrieved successfully',
        ], 200),
    ]);

    $request = new GetTemplate('01jkbxtnaf8z5e1k39444m3m6a');
    $template = $request->createDtoFromResponse((new BunceConnector)->send($request));

    expect($template)->toBeInstanceOf(Template::class)
        ->and($template->id)->toBe('01jkbxtnaf8z5e1k39444m3m6a')
        ->and($template->subject)->toBe('Mobile Verification Code')
        ->and($template->message)->toBe('Your verification code is {{code}}')
        ->and($template->channel)->toBe(TemplateChannel::SMS)
        ->and($template->createdAt)->toBe('2025-02-05T20:46:34.000000Z')
        ->and($template->updatedAt)->toBe('2025-02-05T20:46:34.000000Z');
});
