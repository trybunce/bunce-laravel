<?php

declare(strict_types=1);

use Bunce\Laravel\Exceptions\BunceException;

it('extends the runtime exception', function (): void {
    $exception = new BunceException('Something failed.', 7);

    expect($exception)->toBeInstanceOf(RuntimeException::class)
        ->and($exception->getMessage())->toBe('Something failed.')
        ->and($exception->getCode())->toBe(7);
});

it('drops call arguments from the stack trace', function (): void {
    $ignoreArgs = ini_get('zend.exception_ignore_args');
    ini_set('zend.exception_ignore_args', '0');

    try {
        $throwWith = function (string $secretKey, object $request): BunceException {
            return new BunceException('Something failed.');
        };

        $exception = $throwWith('sk_test_argument', new ArrayObject(['X-Authorization' => 'sk_test_argument']));

        expect(print_r($exception, true))->not->toContain('sk_test_argument')
            ->and($exception->getTraceAsString())->not->toContain('sk_test_argument')
            ->and($exception->getTrace())->not->toBeEmpty();

        foreach ($exception->getTrace() as $frame) {
            expect($frame)->not->toHaveKey('args');
        }
    } finally {
        ini_set('zend.exception_ignore_args', $ignoreArgs === false ? '0' : $ignoreArgs);
    }
});
