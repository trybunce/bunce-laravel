<?php

declare(strict_types=1);

namespace Bunce\Laravel;

use Saloon\Http\Connector;

class BunceConnector extends Connector
{
    public const VERSION = '0.1.0';

    public const DEFAULT_BASE_URL = 'https://api.bunce.so/v1';

    public function resolveBaseUrl(): string
    {
        return self::DEFAULT_BASE_URL;
    }
}
