<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Messaging\CreateTemplateData;
use Bunce\Laravel\Enums\TemplateChannel;
use Bunce\Laravel\Exceptions\BunceValidationException;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Messaging\CreateTemplate;
use Bunce\Laravel\Resources\Messaging\Template;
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

it('maps the response to a Template', function (): void {
    MockClient::global([
        CreateTemplate::class => MockResponse::make([
            'success' => true,
            'data' => [
                'id' => '01jkbxtnaf8z5e1k39444m3m6a',
                'subject' => 'Mobile Verification Code',
                'message' => 'Your verification code is {{code}}',
                'channel' => 'sms',
                'created_at' => '2025-02-05T20:46:34.000000Z',
                'updated_at' => '2025-02-05T20:46:34.000000Z',
            ],
            'message' => 'Template created successfully.',
        ], 200),
    ]);

    $template = (new BunceConnector)
        ->send(new CreateTemplate(new CreateTemplateData('Mobile Verification Code', 'Your verification code is {{code}}', 'sms')))
        ->dtoOrFail();

    assert($template instanceof Template);

    expect($template->id)->toBe('01jkbxtnaf8z5e1k39444m3m6a')
        ->and($template->subject)->toBe('Mobile Verification Code')
        ->and($template->channel)->toBe(TemplateChannel::SMS)
        ->and($template->createdAt)->toBe('2025-02-05T20:46:34.000000Z');
});

it('creates a template through the facade', function (): void {
    $mockClient = MockClient::global([
        CreateTemplate::class => MockResponse::make([
            'success' => true,
            'data' => [
                'id' => '01jkbxtnaf8z5e1k39444m3m6a',
                'subject' => 'Welcome',
                'message' => 'Hello {{name}}',
                'channel' => 'email',
                'created_at' => '2025-02-05T20:46:34.000000Z',
                'updated_at' => '2025-02-05T20:46:34.000000Z',
            ],
            'message' => 'Template created successfully.',
        ], 200),
    ]);

    // The facade has no @method lines until the facade task adds them, so Larastan only accepts the root here.
    $connector = Bunce::getFacadeRoot();

    assert($connector instanceof BunceConnector);

    $template = $connector->createTemplate(new CreateTemplateData('Welcome', 'Hello {{name}}', TemplateChannel::EMAIL));

    expect($template->id)->toBe('01jkbxtnaf8z5e1k39444m3m6a')
        ->and($template->channel)->toBe(TemplateChannel::EMAIL);

    $mockClient->assertSentCount(1);
});

it('throws a validation exception when the template is rejected', function (): void {
    MockClient::global([
        CreateTemplate::class => MockResponse::make([
            'success' => false,
            'message' => 'The subject field is required.',
            'errors' => ['subject' => ['The subject field is required.']],
        ], 422),
    ]);

    try {
        (new BunceConnector)->createTemplate(new CreateTemplateData('', 'Hello', TemplateChannel::EMAIL));
    } catch (BunceValidationException $exception) {
        expect($exception->getStatusCode())->toBe(422)
            ->and($exception->getMessage())->toBe('The subject field is required.')
            ->and($exception->getErrors())->toBe(['subject' => ['The subject field is required.']]);

        return;
    }

    throw new RuntimeException('Expected a BunceValidationException.');
});
