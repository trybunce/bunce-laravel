<?php

declare(strict_types=1);

use Bunce\Laravel\Tests\TestCase;
use Saloon\Config;
use Saloon\Http\Faking\MockClient;

require_once __DIR__.'/Support/artisan.php';

Config::preventStrayRequests();

uses(TestCase::class)
    ->beforeEach(function (): void {
        MockClient::destroyGlobal();
    })
    ->in(__DIR__);
