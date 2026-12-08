<?php

declare(strict_types=1);

use Bunce\Laravel\BunceConnector;
use Bunce\Laravel\DataTransferObjects\Broadcasts\GetBroadcastLogsData;
use Bunce\Laravel\Enums\BroadcastChannel;
use Bunce\Laravel\Enums\BroadcastLogStatus;
use Bunce\Laravel\Requests\Broadcasts\GetBroadcastLogs;
use Saloon\Http\Faking\MockClient;
use Saloon\Http\Faking\MockResponse;
use Saloon\Http\Response;

it('gets /broadcast/logs with the channel, broadcast, page size and cursor', function (): void {
    $mockClient = new MockClient([MockResponse::make(['success' => true, 'data' => []])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new GetBroadcastLogs(new GetBroadcastLogsData(
        channel: BroadcastChannel::EMAIL,
        broadcastId: 'b-1',
        perPage: 50,
        cursor: 'abc',
    )));

    $mockClient->assertSent(function (GetBroadcastLogs $request, Response $response): bool {
        $sent = $response->getPsrRequest();

        return $sent->getMethod() === 'GET'
            && $sent->getUri()->getPath() === '/v1/broadcast/logs'
            && $sent->getUri()->getQuery() === 'channel=email&broadcast_id=b-1&per_page=50&cursor=abc';
    });
});

it('sends no query by default', function (): void {
    $mockClient = new MockClient([MockResponse::make(['success' => true, 'data' => []])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new GetBroadcastLogs);

    $mockClient->assertSent(function (GetBroadcastLogs $request, Response $response): bool {
        $uri = $response->getPsrRequest()->getUri();

        return $uri->getPath() === '/v1/broadcast/logs' && $uri->getQuery() === '';
    });
});

it('filters the logs by statuses', function (): void {
    $mockClient = new MockClient([MockResponse::make(['success' => true, 'data' => []])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new GetBroadcastLogs(new GetBroadcastLogsData(statuses: [BroadcastLogStatus::SENT, BroadcastLogStatus::OPENED])));

    $mockClient->assertSent(function (GetBroadcastLogs $request, Response $response): bool {
        parse_str($response->getPsrRequest()->getUri()->getQuery(), $query);

        return $query === ['statuses' => ['sent', 'opened']];
    });
});

it('filters the logs by customer IDs', function (): void {
    $mockClient = new MockClient([MockResponse::make(['success' => true, 'data' => []])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new GetBroadcastLogs(new GetBroadcastLogsData(customerIds: ['c-1', 'c 2@x'])));

    $mockClient->assertSent(function (GetBroadcastLogs $request, Response $response): bool {
        parse_str($response->getPsrRequest()->getUri()->getQuery(), $query);

        return $query === ['customer_ids' => ['c-1', 'c 2@x']];
    });
});

it('filters the logs by a date range', function (): void {
    $mockClient = new MockClient([MockResponse::make(['success' => true, 'data' => []])]);
    $connector = new BunceConnector;
    $connector->withMockClient($mockClient);

    $connector->send(new GetBroadcastLogs(new GetBroadcastLogsData(from: '2026-11-01', to: '2026-11-30')));

    $mockClient->assertSent(function (GetBroadcastLogs $request, Response $response): bool {
        return $response->getPsrRequest()->getUri()->getQuery() === 'from=2026-11-01&to=2026-11-30';
    });
});
