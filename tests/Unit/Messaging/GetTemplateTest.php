<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\Enums\TemplateChannel;
use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Exceptions\BunceNotFoundException;
use Bunce\Laravel\Exceptions\InvalidPathSegmentException;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Messaging\GetTemplate;
use Bunce\Laravel\Resources\Messaging\Template;
use Bunce\Laravel\Tests\Support\PlainConnector;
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

it('gets a template through the facade', function (): void {
    $mockClient = MockClient::global([
        GetTemplate::class => MockResponse::make([
            'success' => true,
            'data' => [
                'id' => '01jkbxtnaf8z5e1k39444m3m6a',
                'subject' => 'Welcome',
                'message' => 'Hello {{name}}',
                'channel' => 'email',
                'created_at' => '2025-02-06T10:00:00.000000Z',
                'updated_at' => '2025-02-06T10:00:00.000000Z',
            ],
        ], 200),
    ]);

    $template = Bunce::getTemplate('01jkbxtnaf8z5e1k39444m3m6a');

    expect($template->id)->toBe('01jkbxtnaf8z5e1k39444m3m6a')
        ->and($template->subject)->toBe('Welcome')
        ->and($template->channel)->toBe(TemplateChannel::EMAIL);

    $mockClient->assertSent(
        fn (Request $request, Response $response): bool => $response->getPendingRequest()->getUri()->getPath() === '/v1/messaging/transactional/templates/01jkbxtnaf8z5e1k39444m3m6a',
    );
});

it('throws a not found exception when the template does not exist', function (): void {
    MockClient::global([
        GetTemplate::class => MockResponse::make(['success' => false, 'message' => 'Template not found'], 404),
    ]);

    try {
        (new BunceConnector)->getTemplate('01jkbxtnaf8z5e1k39444m3m6a');
    } catch (BunceNotFoundException $exception) {
        expect($exception->getStatusCode())->toBe(404)
            ->and($exception->getMessage())->toBe('Template not found');

        return;
    }

    throw new RuntimeException('Expected a BunceNotFoundException.');
});

it('rejects unsafe IDs in getTemplate()', function (string $templateId): void {
    $mockClient = MockClient::global([
        GetTemplate::class => MockResponse::make(['success' => true, 'data' => []], 200),
    ]);

    expect(fn () => (new BunceConnector)->getTemplate($templateId))->toThrow(InvalidPathSegmentException::class);

    $mockClient->assertNothingSent();
})->with(['', 'a/b']);

it('encodes a template ID that is safe but has special characters', function (): void {
    $mockClient = MockClient::global([
        GetTemplate::class => MockResponse::make(['success' => true, 'data' => ['id' => 'a b@c']], 200),
    ]);

    (new BunceConnector)->getTemplate('a b@c');

    $mockClient->assertSent(
        fn (Request $request, Response $response): bool => $response->getPendingRequest()->getUri()->getPath() === '/v1/messaging/transactional/templates/a%20b%40c',
    );
});

it('refuses a response that was not sent through the BunceConnector', function (): void {
    (new GetTemplate('t1'))->createDtoFromResponse(PlainConnector::respond(['success' => true, 'data' => ['id' => 't1']], 200));
})->throws(BunceException::class, 'The response was not sent through the BunceConnector.');
