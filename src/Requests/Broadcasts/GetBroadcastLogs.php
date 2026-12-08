<?php

declare(strict_types=1);

namespace Bunce\Laravel\Requests\Broadcasts;

use Bunce\Laravel\DataTransferObjects\Broadcasts\GetBroadcastLogsData;
use Saloon\Enums\Method;
use Saloon\Http\Request;

class GetBroadcastLogs extends Request
{
    protected Method $method = Method::GET;

    public function __construct(private readonly ?GetBroadcastLogsData $filters = null) {}

    public function resolveEndpoint(): string
    {
        return '/broadcast/logs';
    }

    /**
     * @return array<string, int|string|list<string>>
     */
    protected function defaultQuery(): array
    {
        return $this->filters?->toArray() ?? [];
    }
}
