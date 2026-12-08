<?php

declare(strict_types=1);

namespace Bunce\Laravel\Resources;

/**
 * The outcome of a bulk request: the rows that were saved and the errors of the rows that were not.
 */
class BulkResult
{
    /**
     * @param  list<array<string, mixed>>  $saved
     * @param  array<int|string, string>  $errors
     */
    public function __construct(
        public readonly array $saved,
        public readonly array $errors,
    ) {}

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }
}
