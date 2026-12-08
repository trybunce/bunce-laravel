<?php

declare(strict_types=1);

use Bunce\Laravel\Enums\SegmentType;
use Bunce\Laravel\Exceptions\BunceValidationException;
use Bunce\Laravel\Facades\Bunce;
use Bunce\Laravel\Requests\Segments\GetSegments;
use Bunce\Laravel\Resources\Segments\Segment;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Request;
use Saloon\Http\Response;

it('lists the segments of a page through the facade root', function (): void {
    MockClient::global([
        GetSegments::class => MockResponse::make([
            'success' => true,
            'message' => 'Segments',
            'data' => [
                [
                    'id' => 'seg_1',
                    'name' => 'VIPs',
                    'description' => null,
                    'conditions' => null,
                    'type' => 'manual',
                    'all_customers' => 0,
                    'created_at' => '2024-12-05 08:30:16',
                ],
            ],
        ]),
    ]);

    $segments = Bunce::getSegments(page: 2, perPage: 10);

    expect($segments)->toHaveCount(1)
        ->and($segments[0])->toBeInstanceOf(Segment::class)
        ->and($segments[0]->id)->toBe('seg_1')
        ->and($segments[0]->type)->toBe(SegmentType::MANUAL)
        ->and($segments[0]->allCustomers)->toBeFalse();

    MockClient::getGlobal()?->assertSent(function (Request $request, Response $response): bool {
        return $response->getPsrRequest()->getUri()->getQuery() === 'page=2&per_page=10';
    });
});

it('throws a validation exception when the API rejects the page', function (): void {
    MockClient::global([
        GetSegments::class => MockResponse::make([
            'success' => false,
            'message' => 'The given data was invalid.',
            'errors' => ['page' => ['The page must be at least 1.']],
        ], 422),
    ]);

    Bunce::getSegments(page: 0);
})->throws(BunceValidationException::class, 'The given data was invalid.');

it('sends no query by default', function (): void {
    MockClient::global([
        GetSegments::class => MockResponse::make(['success' => true, 'message' => 'Segments', 'data' => []]),
    ]);

    expect(Bunce::getSegments())->toBe([]);

    MockClient::getGlobal()?->assertSent(function (Request $request, Response $response): bool {
        $uri = $response->getPsrRequest()->getUri();

        return $uri->getPath() === '/v1/segments' && $uri->getQuery() === '';
    });
});
