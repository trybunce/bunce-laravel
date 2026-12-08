<?php

declare(strict_types=1);

use Bunce\Laravel\Exceptions\BunceException;

it('extends the runtime exception', function (): void {
    $exception = new BunceException('Something failed.', 7);

    expect($exception)->toBeInstanceOf(RuntimeException::class)
        ->and($exception->getMessage())->toBe('Something failed.')
        ->and($exception->getCode())->toBe(7);
});
