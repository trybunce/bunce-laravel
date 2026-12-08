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
        $baseUrl = config('bunce.base_url');

        if (! is_string($baseUrl) || trim($baseUrl) === '') {
            return self::DEFAULT_BASE_URL;
        }

        $baseUrl = rtrim($baseUrl, '/');

        return preg_match('#/v\d+$#', $baseUrl) === 1 ? $baseUrl : $baseUrl.'/v1';
    }
}
