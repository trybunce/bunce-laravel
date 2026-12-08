<?php

declare(strict_types=1);

namespace Bunce\Laravel\Tests\Support;

use Saloon\Enums\Method;
use Saloon\Http\Request;

/**
 * A minimal request that lets the core tests exercise the connector.
 */
class PingRequest extends Request
{
    protected Method $method = Method::GET;

    public function resolveEndpoint(): string
    {
        return '/ping';
    }
}
