<?php

declare(strict_types=1);

namespace Bunce\Laravel\Actions;

/**
 * What an import of Eloquent rows into Bunce customers did.
 */
class ImportCustomersResult
{
    /**
     * @param  int  $imported  Rows that Bunce accepted.
     * @param  int  $failed  Rows that Bunce rejected.
     * @param  int  $skipped  Rows that were not sent because a required value is missing.
     * @param  list<string>  $errors  The messages of the rejections.
     * @param  list<string>  $skipReasons  Why rows were skipped, one message per row.
     * @param  string|null  $stoppedBy  The message of the error that stopped the import before its end.
     */
    public function __construct(
        public readonly int $imported = 0,
        public readonly int $failed = 0,
        public readonly int $skipped = 0,
        public readonly array $errors = [],
        public readonly array $skipReasons = [],
        public readonly ?string $stoppedBy = null,
    ) {}

    /**
     * Whether rows were rejected or the import stopped early.
     */
    public function hasFailures(): bool
    {
        return $this->failed > 0 || $this->stoppedBy !== null;
    }
}
