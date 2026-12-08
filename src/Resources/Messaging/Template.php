<?php

declare(strict_types=1);

namespace Bunce\Laravel\Resources\Messaging;

use Bunce\Laravel\Enums\TemplateChannel;
use Bunce\Laravel\Exceptions\BunceException;

/**
 * A message template.
 */
class Template
{
    public function __construct(
        public readonly string $id,
        public readonly ?string $subject,
        public readonly ?string $message,
        public readonly TemplateChannel|string|null $channel,
        public readonly ?string $createdAt,
        public readonly ?string $updatedAt,
    ) {}

    /**
     * Other values that are missing or have the wrong type read as null.
     * A channel that is not a TemplateChannel case stays a string.
     *
     * @param  array{id?: mixed, subject?: mixed, message?: mixed, channel?: mixed, created_at?: mixed, updated_at?: mixed}  $data
     *
     * @throws BunceException when the data has no id
     */
    public static function fromArray(array $data): self
    {
        $id = $data['id'] ?? null;

        if (! is_string($id)) {
            throw new BunceException('The Bunce API template has no id.');
        }

        $channel = $data['channel'] ?? null;

        return new self(
            $id,
            is_string($data['subject'] ?? null) ? $data['subject'] : null,
            is_string($data['message'] ?? null) ? $data['message'] : null,
            is_string($channel) ? (TemplateChannel::tryFrom($channel) ?? $channel) : null,
            is_string($data['created_at'] ?? null) ? $data['created_at'] : null,
            is_string($data['updated_at'] ?? null) ? $data['updated_at'] : null,
        );
    }
}
