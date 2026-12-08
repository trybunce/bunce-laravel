<?php

declare(strict_types=1);

namespace Bunce\Laravel\Facades;

use Bunce\Laravel\BunceConnector;
use Illuminate\Support\Facades\Facade;

/**
 * @see BunceConnector
 */
class Bunce extends Facade
{
    protected static function getFacadeAccessor(): string
    {
        return 'bunce';
    }
}
