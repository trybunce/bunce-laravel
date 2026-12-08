<?php

declare(strict_types=1);

namespace Bunce\Laravel\Resources;

use Bunce\Laravel\Responses\BunceApiResponse;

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

    /**
     * Reads `data.saved` and `data.errors`. A missing or malformed part becomes empty.
     */
    public static function fromResponse(BunceApiResponse $response): self
    {
        $data = $response->dataObject();

        $saved = [];

        if (is_array($data['saved'] ?? null)) {
            foreach ($data['saved'] as $row) {
                if (! is_array($row)) {
                    continue;
                }

                $keyed = [];

                foreach ($row as $key => $value) {
                    $keyed[(string) $key] = $value;
                }

                $saved[] = $keyed;
            }
        }

        $errors = [];

        if (is_array($data['errors'] ?? null)) {
            foreach ($data['errors'] as $key => $message) {
                if (is_string($message)) {
                    $errors[$key] = $message;
                }
            }
        }

        return new self($saved, $errors);
    }

    public function hasErrors(): bool
    {
        return $this->errors !== [];
    }
}
