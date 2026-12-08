<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Broadcasts;

use Bunce\Laravel\DataTransferObjects\Broadcasts\GetBroadcastLogsData;
use Bunce\Laravel\Exceptions\BunceException;
use Bunce\Laravel\Resources\Broadcasts\BroadcastLog;
use Bunce\Laravel\Resources\CursorPage;
use Bunce\Laravel\Responses\BunceApiResponse;
use Saloon\Enums\Method;
use Saloon\Http\Request;
use Saloon\Http\Response;

class GetBroadcastLogs extends Request
{
    protected Method $method = Method::GET;

    public function __construct(private readonly ?GetBroadcastLogsData $filters = null) {}

    public function resolveEndpoint(): string
    {
        return '/broadcast/logs';
    }

    /**
     * @return CursorPage<BroadcastLog>
     */
    public function createDtoFromResponse(Response $response): CursorPage
    {
        if (! $response instanceof BunceApiResponse) {
            throw new BunceException('The response was not sent through the Bunce connector.');
        }

        return CursorPage::fromResponse($response, BroadcastLog::fromArray(...));
    }

    /**
     * @return array<string, int|string|list<string>>
     */
    protected function defaultQuery(): array
    {
        return $this->filters?->toArray() ?? [];
    }
}
