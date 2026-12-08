<?php

declare(strict_types=1);

namespace Bunce\Laravel\Tests\Fixtures;

use GuzzleHttp\Exception\TransferException;
use RuntimeException;

/**
 * A Guzzle transfer exception that escapes Saloon.
 *
 * Guzzle 8 requires a request in the TransferException constructor and Guzzle 7 takes none, so this fixture calls the
 * RuntimeException constructor directly and builds on both.
 */
class EscapedTransferException extends TransferException
{
    public function __construct(string $message, int $code = 0)
    {
        RuntimeException::__construct($message, $code);
    }
}
