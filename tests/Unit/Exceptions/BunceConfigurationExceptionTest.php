<?php

declare(strict_types=1);

use Bunce\Laravel\Exceptions\BunceConfigurationException;
use Bunce\Laravel\Exceptions\BunceException;

it('is a bunce exception', function (): void {
    $exception = new BunceConfigurationException('The base url is invalid.');

    expect($exception)->toBeInstanceOf(BunceException::class)
        ->and($exception->getMessage())->toBe('The base url is invalid.');
});
